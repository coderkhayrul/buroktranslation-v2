<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\OrderFileKind;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use App\Enums\QuoteStatus;
use App\Enums\ReviewStatus;
use App\Enums\TeamRole;
use App\Models\Admin;
use App\Models\BusinessInvitation;
use App\Models\Invoice;
use App\Models\Language;
use App\Models\Order;
use App\Models\OrderFile;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\User;
use App\Notifications\Customers\BusinessInvitationSent;
use App\Notifications\Orders\CustomerRevisionRequested;
use App\Services\Invoices\InvoiceService;
use App\Services\Orders\OrderFileService;
use App\Services\Payments\PaymentService;
use App\Services\Settings\SettingService;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Phase 9: the customer portal (/account/*), business rates, Net-30 billing and teams. */
class CustomerPortalTest extends TestCase
{
    use RefreshDatabase;

    private Language $spanish;

    private Language $english;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();
        Http::preventStrayRequests();
        $this->spanish = Language::query()->create(['name_en' => 'Spanish', 'name_native' => 'Español', 'code' => 'es', 'is_active' => true]);
        $this->english = Language::query()->create(['name_en' => 'English', 'name_native' => 'English', 'code' => 'en', 'is_active' => true]);
        app(SettingService::class)->update('payments', ['bank_enabled' => true, 'bank_account_name' => 'Burok Translation LLC', 'bank_name' => 'First Bank', 'bank_account_number' => '000123456789'], null);
    }

    // ---------------------------------------------------------------- overview & orders

    public function test_the_overview_shows_active_orders_payments_due_and_recent_activity(): void
    {
        $me = User::factory()->create(['first_name' => 'Ana']);
        $active = $this->paidOrder($me);
        $unpaid = Order::factory()->forUser($me)->create(['total_cents' => 4400]);
        $unpaid->forceFill(['status' => OrderStatus::PendingPayment])->save();
        $this->delivered($this->paidOrder($me));

        $this->actingAs($me, 'web')->get('/account')->assertRedirect('/account/dashboard');
        $this->get(route('account.dashboard'))->assertOk()
            ->assertSee('Hi Ana')->assertSee($active->number)->assertSee($unpaid->number)
            ->assertSee('$44.00')->assertSee('1 order is waiting for payment')
            ->assertSee("You placed order {$active->number}");

        $this->get(route('account.orders.index'))->assertOk()->assertSee($active->number)->assertSee($unpaid->number);
        $this->get(route('account.orders.index', ['tab' => 'payment']))->assertOk()->assertSee($unpaid->number)->assertDontSee($active->number);
        $this->get(route('account.orders.show', $active))->assertOk()->assertSee('Progress')->assertSee('source.pdf');
    }

    public function test_customers_only_see_their_own_orders_files_and_invoices(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $theirs = $this->paidOrder($other);
        $theirFile = $theirs->files()->sole();
        $mine = $this->paidOrder($me);
        $invoice = app(InvoiceService::class)->issueForOrder($theirs);

        $this->actingAs($me, 'web');
        $this->get(route('account.orders.show', $theirs))->assertNotFound();
        $this->get(route('account.orders.files.download', [$theirs, $theirFile]))->assertNotFound();
        $this->get(route('account.orders.files.download', [$mine, $theirFile]))->assertNotFound(); // file of another order
        $this->get(route('account.invoices.pdf', $invoice))->assertNotFound();
        $this->post(route('account.invoices.pay', $invoice), ['payment' => 'bank_transfer'])->assertNotFound();
        $this->delete(route('account.orders.files.destroy', $theirs))->assertNotFound();
        $this->post(route('account.orders.revision', $theirs), ['body' => 'Please change page two.'])->assertNotFound();
        $this->get(route('account.orders.index'))->assertDontSee($theirs->number);
        $this->assertSame(1, $theirs->files()->count());

        $this->get(route('account.orders.files.download', [$mine, $mine->files()->sole()]))->assertOk();
    }

    public function test_team_owners_and_admins_see_team_orders_but_members_only_their_own(): void
    {
        config(['features.business_accounts' => true]); // switched off by default (config/features.php)
        $owner = User::factory()->business()->create();
        $account = $owner->businessAccount;
        $member = $this->joinTeam($account->id, TeamRole::Member);
        $admin = $this->joinTeam($account->id, TeamRole::Admin);
        $memberOrder = $this->paidOrder($member);
        $ownerOrder = $this->paidOrder($owner);

        $this->actingAs($owner, 'web')->get(route('account.orders.show', $memberOrder))->assertOk()->assertSee('placed by');
        $this->actingAs($admin, 'web')->get(route('account.orders.index'))->assertSee($memberOrder->number)->assertSee($ownerOrder->number);
        $this->actingAs($member, 'web')->get(route('account.orders.show', $ownerOrder))->assertNotFound();
        $this->get(route('account.orders.index'))->assertSee($memberOrder->number)->assertDontSee($ownerOrder->number);
    }

    public function test_translations_can_be_downloaded_only_once_released(): void
    {
        $me = User::factory()->create();
        $order = $this->paidOrder($me);
        $translation = app(OrderFileService::class)->store($order, $this->pdf('translation.pdf'), OrderFileKind::Translation, $this->admin());

        $this->actingAs($me, 'web')->get(route('account.orders.files.download', [$order, $translation]))->assertNotFound();

        $translation->forceFill(['released_at' => now()])->save();
        $this->get(route('account.orders.files.download', [$order, $translation]))->assertOk();
    }

    public function test_a_customer_asks_for_changes_to_a_delivered_order(): void
    {
        app(SettingService::class)->update('notifications', ['admin_recipients' => 'team@example.com'], null);
        $me = User::factory()->create();
        $inProgress = $this->paidOrder($me);
        $order = $this->delivered($this->paidOrder($me));

        $this->actingAs($me, 'web')->post(route('account.orders.revision', $inProgress), ['body' => 'Please change page two.'])->assertSessionHasErrors('revision');
        $this->post(route('account.orders.revision', $order), ['body' => 'short'])->assertSessionHasErrors('body');
        $this->post(route('account.orders.revision', $order), ['body' => 'Page 2: the date of birth should be 14 March 1990.'])->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertNotNull($order->revision_requested_at);
        $this->assertStringContainsString('14 March 1990', $order->notes()->sole()->body);
        Notification::assertSentOnDemand(CustomerRevisionRequested::class, fn ($n, $channels, AnonymousNotifiable $to): bool => $to->routes['mail'] === ['team@example.com']);
        $this->post(route('account.orders.revision', $order), ['body' => 'And one more change, please.'])->assertSessionHasErrors('revision');
        $this->get(route('account.orders.show', $order))->assertSee('You asked for changes');

        // Starting the revision (admin) clears the customer's request.
        app(\App\Services\Orders\OrderService::class)->requestRevision($order, $this->admin(), 'Fix the date', true);
        $this->assertNull($order->fresh()->revision_requested_at);
    }

    public function test_a_customer_reviews_a_delivered_order_once(): void
    {
        $me = User::factory()->create(['first_name' => 'Sofia', 'last_name' => 'Rossi']);
        $open = $this->paidOrder($me);
        $order = $this->delivered($this->paidOrder($me));
        $form = ['rating' => 5, 'title' => 'Fast and accepted', 'body' => 'Delivered in a day and accepted by the embassy without questions.'];

        $this->actingAs($me, 'web')->post(route('account.orders.review', $open), $form)->assertSessionHasErrors('review');
        $this->post(route('account.orders.review', $order), [...$form, 'rating' => 6])->assertSessionHasErrors('rating');
        $this->post(route('account.orders.review', $order), $form)->assertSessionHasNoErrors();

        $review = $order->review()->sole();
        $this->assertSame(ReviewStatus::Pending, $review->status);
        $this->assertSame('Sofia R.', $review->author_name);
        $this->post(route('account.orders.review', $order), $form)->assertSessionHasErrors('review');
        $this->get(route('account.orders.show', $order))->assertSee('Your review')->assertSee('Waiting for approval');
    }

    public function test_delete_my_files_removes_them_for_good_once_the_order_is_done(): void
    {
        $me = User::factory()->create();
        $inProgress = $this->paidOrder($me);
        $order = $this->paidOrder($me);
        $translation = app(OrderFileService::class)->store($order, $this->pdf('translation.pdf'), OrderFileKind::Translation, $this->admin());
        $translation->forceFill(['released_at' => now()])->save();
        $this->delivered($order);
        $paths = $order->files()->pluck('path')->all();
        $this->assertCount(2, $paths);

        $this->actingAs($me, 'web')->delete(route('account.orders.files.destroy', $inProgress))->assertSessionHasErrors('files');
        $this->assertSame(1, $inProgress->files()->count());

        $this->delete(route('account.orders.files.destroy', $order))->assertSessionHas('status', '2 files were deleted for good.');
        foreach ($paths as $path) {
            Storage::disk('local')->assertMissing($path);
        }
        $this->assertSame(0, OrderFile::query()->where('order_id', $order->id)->count());
        $this->assertNotNull($order->fresh()->files_deleted_at);
        $this->get(route('account.orders.files.download', [$order, $translation]))->assertNotFound();
        $this->get(route('account.orders.show', $order))->assertSee('You deleted the files of this order');
    }

    // ---------------------------------------------------------------- business rates & Net-30

    public function test_business_rates_and_monthly_invoice_checkout(): void
    {
        config(['features.business_accounts' => true]); // switched off by default (config/features.php)
        $owner = User::factory()->business()->create();
        $owner->businessAccount->forceFill(['page_rate_cents' => 1800, 'net_terms' => true, 'net_terms_days' => 30])->save();
        $personal = User::factory()->create();

        $this->actingAs($personal, 'web')->post('/order', $this->orderForm(['payment' => 'invoice']), ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('payment');

        $this->actingAs($owner, 'web')->get('/order')->assertOk()->assertSee('Monthly invoice');
        $this->post('/order', $this->orderForm(['payment' => 'invoice']), ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('on_account', true);

        $order = Order::query()->where('user_id', $owner->id)->sole();
        $this->assertSame(3600, $order->total_cents); // 2 pages x the $18 business rate
        $this->assertSame(OrderStatus::Received, $order->status);
        $this->assertSame(OrderPaymentStatus::OnAccount, $order->payment_status);
        $this->assertSame($owner->business_account_id, $order->business_account_id);

        // A suspended account pays standard prices and can't use the invoice.
        $owner->businessAccount->forceFill(['status' => 'suspended'])->save();
        $this->post('/order', $this->orderForm(['payment' => 'invoice']), ['Accept' => 'application/json'])->assertJsonValidationErrors('payment');
        $this->post('/order', $this->orderForm(), ['Accept' => 'application/json'])->assertCreated();
        $this->assertSame(4400, Order::query()->where('user_id', $owner->id)->latest('id')->first()->total_cents);
    }

    public function test_an_open_monthly_invoice_is_paid_online_from_billing(): void
    {
        $owner = User::factory()->business()->create();
        $owner->businessAccount->forceFill(['net_terms' => true, 'net_terms_days' => 30])->save();
        $month = CarbonImmutable::now()->subMonthNoOverflow()->startOfMonth();
        $orders = collect([3000, 2000])->map(function (int $cents) use ($owner, $month): Order {
            $order = Order::factory()->forUser($owner)->create(['subtotal_cents' => $cents, 'total_cents' => $cents]);
            $order->forceFill(['status' => OrderStatus::Delivered, 'payment_status' => OrderPaymentStatus::OnAccount, 'placed_at' => $month->addDays(3)])->save();

            return $order;
        });

        $this->assertSame(1, app(InvoiceService::class)->generateMonthly($month));
        $invoice = Invoice::query()->sole();
        $this->assertSame(InvoiceStatus::Open, $invoice->status);
        $this->assertSame(5000, $invoice->total_cents);
        $this->assertNotNull($invoice->due_at);

        $this->actingAs($owner, 'web')->get(route('account.billing'))->assertOk()->assertSee($invoice->number)->assertSee('$50.00');
        $this->get(route('account.invoices.pdf', $invoice))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->post(route('account.invoices.pay', $invoice), ['payment' => 'bank_transfer'])
            ->assertRedirect(route('account.billing'))->assertSessionHas('bank');

        $payment = Payment::query()->where('invoice_id', $invoice->id)->sole();
        $this->assertNull($payment->order_id);
        app(PaymentService::class)->verifyBankTransfer($payment, 5000, 'BANK-1', null, $this->admin());

        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);
        $orders->each(fn (Order $o) => $this->assertSame(OrderPaymentStatus::Paid, $o->fresh()->payment_status));
        $this->post(route('account.invoices.pay', $invoice), ['payment' => 'bank_transfer'])->assertSessionHasErrors('payment');
    }

    public function test_billing_pays_pending_orders_and_lists_quotes_sent_to_the_customer(): void
    {
        $me = User::factory()->create(['email' => 'ana@example.com']);
        $order = Order::factory()->forUser($me)->create(['total_cents' => 2200]);
        $order->forceFill(['status' => OrderStatus::PendingPayment])->save();
        $quote = $this->sentQuote('ana@example.com');
        $notMine = $this->sentQuote('else@example.com');

        $this->actingAs($me, 'web')->get(route('account.billing'))->assertOk()
            ->assertSee($order->number)->assertSee($quote->reference)->assertDontSee($notMine->reference);
        $this->get(route('account.quotes.show', $notMine))->assertNotFound();

        $this->post(route('account.orders.pay', $order), ['payment' => 'stripe'])->assertSessionHasErrors('payment'); // not enabled
        $this->post(route('account.orders.pay', $order), ['payment' => 'bank_transfer'])->assertRedirect(route('account.orders.show', $order))->assertSessionHas('bank');
        $this->assertSame(OrderPaymentStatus::AwaitingTransfer, $order->fresh()->payment_status);

        // Accepting the quote from the account puts the order in the account.
        $this->get(route('account.quotes.show', $quote))->assertOk()->assertSee($quote->reference);
        $this->post(route('account.quotes.accept', $quote), ['payment' => 'bank_transfer', 'terms' => '1'])->assertRedirect();
        $converted = $quote->fresh()->order;
        $this->assertSame($me->id, $converted->user_id);
        $this->get(route('account.orders.show', $converted))->assertOk();
    }

    // ---------------------------------------------------------------- profile & team

    public function test_profile_shipping_and_password_are_updated(): void
    {
        $me = User::factory()->create();

        $this->actingAs($me, 'web')->get(route('account.profile'))->assertOk()->assertSee('Profile &amp; security', false);
        $this->put(route('account.profile.update'), ['first_name' => ' Ana ', 'last_name' => 'Silva', 'phone' => '+1 555 0100', 'newsletter_opt_in' => '1'])->assertSessionHasNoErrors();
        $this->put(route('account.profile.shipping'), ['ship_address_line' => '1 Main St'])->assertSessionHasErrors(['ship_city', 'ship_postal_code', 'ship_country']);
        $this->put(route('account.profile.shipping'), ['ship_address_line' => '1 Main St', 'ship_city' => 'Austin', 'ship_postal_code' => '73301', 'ship_country' => 'United States'])->assertSessionHasNoErrors();

        $me->refresh();
        $this->assertSame('Ana Silva', $me->name);
        $this->assertTrue($me->newsletter_opt_in);
        $this->assertSame('Austin', $me->ship_city);
        $this->get('/order')->assertSee('value="1 Main St"', false);

        $this->put(route('account.profile.password'), ['current_password' => 'wrong-one', 'password' => 'NewSecret123', 'password_confirmation' => 'NewSecret123'])
            ->assertSessionHasErrors('current_password');
        $this->put(route('account.profile.password'), ['current_password' => 'Password123', 'password' => 'NewSecret123', 'password_confirmation' => 'NewSecret123'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NewSecret123', $me->fresh()->password));
        $this->assertAuthenticated('web');
    }

    public function test_an_owner_invites_a_teammate_who_joins_within_the_seat_limit(): void
    {
        config(['features.business_accounts' => true]); // switched off by default (config/features.php)
        $owner = User::factory()->business()->create();
        $account = $owner->businessAccount;
        $account->forceFill(['seat_limit' => 2])->save();
        $invitee = User::factory()->create(['email' => 'new@acme.test']);

        $this->actingAs($owner, 'web')->get(route('account.profile'))->assertOk()->assertSee('1 of 2 seats used');
        $this->post(route('account.team.invite'), ['email' => 'NEW@acme.test', 'role' => 'admin'])->assertSessionHasNoErrors();
        $this->post(route('account.team.invite'), ['email' => 'third@acme.test', 'role' => 'member'])->assertSessionHasErrors(); // no seat left
        $this->post(route('account.team.invite'), ['email' => 'x@acme.test', 'role' => 'owner'])->assertSessionHasErrors('role');

        $url = null;
        Notification::assertSentOnDemand(BusinessInvitationSent::class, function (BusinessInvitationSent $n) use (&$url): bool {
            $url = $n->toMail(new AnonymousNotifiable)->actionUrl;

            return true;
        });
        $this->assertNotNull($url);
        $this->assertSame(1, BusinessInvitation::query()->count());

        // Someone else can't use it.
        $stranger = User::factory()->create();
        $this->actingAs($stranger, 'web')->get($url)->assertOk()->assertSee('sent to another email address');
        $this->post($url)->assertSessionHasErrors('invitation');

        $this->actingAs($invitee, 'web')->get($url)->assertOk()->assertSee('Join '.$account->name);
        $this->post($url)->assertRedirect(route('account.profile'));
        $invitee->refresh();
        $this->assertSame($account->id, $invitee->business_account_id);
        $this->assertSame(TeamRole::Admin, $invitee->team_role);
        $this->post($url)->assertRedirect(route('account.profile')); // already joined: harmless

        // The new admin manages the team, but can't edit the company.
        $this->put(route('account.team.company'), ['name' => 'Hijack', 'billing_email' => 'x@acme.test'])->assertForbidden();
        $member = $this->joinTeam($account->id, TeamRole::Member);
        $this->patch(route('account.team.role', $member), ['role' => 'admin'])->assertSessionHasNoErrors();
        $this->assertSame(TeamRole::Admin, $member->fresh()->team_role);
        $this->delete(route('account.team.remove', $owner))->assertSessionHasErrors('member');

        // Members can't manage the team; anyone but the owner can leave.
        $this->patch(route('account.team.role', $member), ['role' => 'member']);
        $this->actingAs($member->fresh(), 'web')->post(route('account.team.invite'), ['email' => 'y@acme.test', 'role' => 'member'])->assertForbidden();
        $this->post(route('account.team.leave'))->assertRedirect(route('account.profile'));
        $this->assertNull($member->fresh()->business_account_id);
    }

    public function test_the_owner_edits_the_company_details(): void
    {
        config(['features.business_accounts' => true]); // switched off by default (config/features.php)
        $owner = User::factory()->business()->create();

        $this->actingAs($owner, 'web')->put(route('account.team.company'), ['name' => 'Acme Legal LLC', 'billing_email' => 'AP@acme.test', 'tax_id' => 'US-123'])->assertSessionHasNoErrors();
        $account = $owner->businessAccount->fresh();
        $this->assertSame('Acme Legal LLC', $account->name);
        $this->assertSame('ap@acme.test', $account->billing_email);
        $this->put(route('account.team.company'), ['name' => '', 'billing_email' => 'bad'])->assertSessionHasErrorsIn('company', ['name', 'billing_email']);
    }

    // ---------------------------------------------------------------- helpers

    private function paidOrder(User $user): Order
    {
        $order = Order::factory()->forUser($user)->create([
            'quantity' => 1, 'subtotal_cents' => 2200, 'total_cents' => 2200,
            'source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id,
        ]);
        $order->forceFill(['status' => OrderStatus::Received, 'payment_status' => OrderPaymentStatus::Paid, 'paid_cents' => 2200, 'paid_at' => now(), 'placed_at' => now(), 'due_at' => now()->addDay(), 'payment_gateway' => PaymentGateway::BankTransfer])->save();
        app(OrderFileService::class)->store($order, $this->pdf('source.pdf'), OrderFileKind::Source, null, null, ['pages' => 1]);

        return $order->refresh();
    }

    private function delivered(Order $order): Order
    {
        $order->forceFill(['status' => OrderStatus::Delivered, 'delivered_at' => now()])->save();

        return $order;
    }

    private function joinTeam(int $accountId, TeamRole $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['business_account_id' => $accountId, 'team_role' => $role, 'account_type' => 'business'])->save();

        return $user->refresh();
    }

    private function sentQuote(string $email): Quote
    {
        $quote = new Quote(['customer_name' => 'Ana', 'customer_email' => $email, 'service_type' => 'standard', 'source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id, 'quantity' => 900, 'turnaround_hours' => 24, 'valid_until' => now()->addWeek()]);
        $quote->forceFill(['reference' => 'Q-'.random_int(100000, 999999), 'lines' => [['label' => 'Translation', 'amount_cents' => 9000]], 'total_cents' => 9000, 'status' => QuoteStatus::Sent, 'sent_at' => now(), 'token_hash' => hash('sha256', $email)])->save();

        return $quote->refresh();
    }

    private function admin(): Admin
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        return Admin::factory()->role('super-admin')->create();
    }

    /** @param array<string, mixed> $overrides */
    private function orderForm(array $overrides = []): array
    {
        return [
            'service' => 'certified', 'source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id,
            'purpose' => 'immigration', 'files' => [$this->pdf('a.pdf'), $this->pdf('b.pdf')], 'pages' => [1, 1],
            'full_name' => 'Ken Ito', 'email' => 'ken@acme.test', 'payment' => 'bank_transfer', 'terms' => '1', ...$overrides,
        ];
    }

    private function pdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << >>\n%%EOF\n");
    }
}
