<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\AssignmentStatus;
use App\Enums\LinguistStatus;
use App\Enums\OrderFileKind;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use App\Enums\PayoutMethod;
use App\Enums\QuoteStatus;
use App\Enums\ShipmentStatus;
use App\Jobs\SendSmsMessage;
use App\Models\Assignment;
use App\Models\Language;
use App\Models\Linguist;
use App\Models\Order;
use App\Models\OrderFile;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\Role;
use App\Notifications\Orders\OrderAdminAlert;
use App\Notifications\Orders\OrderDelivered;
use App\Notifications\Orders\OrderLinguistAssigned;
use App\Notifications\Orders\OrderPlaced;
use App\Notifications\Orders\QuoteSent;
use App\Services\Linguist\AssignmentService;
use App\Services\Orders\OrderFileService;
use App\Services\Payments\PaymentService;
use App\Services\Settings\SettingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class OrdersTest extends AdminTestCase
{
    private Language $spanish;

    private Language $english;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();
        $this->spanish = Language::query()->create(['name_en' => 'Spanish', 'name_native' => 'Español', 'code' => 'es', 'is_active' => true]);
        $this->english = Language::query()->create(['name_en' => 'English', 'name_native' => 'English', 'code' => 'en', 'is_active' => true]);
        app(SettingService::class)->update('payments', ['bank_enabled' => true, 'bank_account_name' => 'Burok Translation LLC', 'bank_name' => 'First Bank', 'bank_account_number' => '000123456789'], null);
    }

    // ---------------------------------------------------------------- public order form

    public function test_an_order_is_priced_on_the_server_saved_with_its_files_and_shipment(): void
    {
        $this->get('/order')->assertOk()->assertSee('Start your order')->assertSee('Bank transfer')->assertDontSee('payCard');

        $response = $this->post('/order', $this->orderForm([
            'pages' => [2, 1],
            'rush' => '1',
            'apostille' => '1',
            'printed_copy' => '1',
            'shipping_method' => 'overnight',
            'ship_address' => '1 Main St', 'ship_city' => 'Austin', 'ship_zip' => '73301', 'ship_country' => 'United States',
            'total' => '1.00', // ignored: the server prices the order
        ]), ['Accept' => 'application/json']);

        $response->assertCreated()->assertJsonPath('redirect_url', null)->assertJsonPath('bank.account_name', 'Burok Translation LLC');
        $order = Order::query()->sole();
        // 3 pages x $22 = 66, rush +50% = 33, apostille 89 (notarization included), overnight 39.95
        $this->assertSame(22795, $order->total_cents);
        $this->assertSame(3, $order->quantity);
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame(OrderPaymentStatus::AwaitingTransfer, $order->payment_status);
        $this->assertTrue($order->apostille && $order->notarization && $order->rush);
        $this->assertSame([2, 1], $order->sourceFiles()->orderBy('id')->pluck('pages')->all());
        $this->assertNull($order->sourceFiles()->first()->uploaded_by_admin_id);
        $this->assertSame(ShipmentStatus::Pending, $order->shipment->status);
        $this->assertSame(3995, $order->shipment->fee_cents);
        $this->assertSame('Austin', $order->shipment->city);
        $this->assertSame(12, $order->details['turnaround_hours']); // rush, 3 pages
        Notification::assertNothingSent(); // nothing until the money arrives

        // The browser that placed it can open it on the tracking page without the email.
        $this->get('/track?order='.$order->number)->assertOk()->assertSee($order->number)->assertSee('"awaiting_transfer":true', false);
    }

    public function test_bank_transfer_verification_starts_the_order_and_sends_the_confirmation(): void
    {
        app(SettingService::class)->update('notifications', ['admin_recipients' => 'team@example.com'], null);
        $this->post('/order', $this->orderForm(), ['Accept' => 'application/json'])->assertCreated();
        $order = Order::query()->sole();
        $payment = Payment::query()->sole();

        app(PaymentService::class)->verifyBankTransfer($payment, $order->total_cents, 'BANK-9', null, $this->admin(Role::MANAGER));

        $order->refresh();
        $this->assertSame(OrderStatus::Received, $order->status);
        $this->assertNotNull($order->placed_at);
        $this->assertEqualsWithDelta(now()->addHours(24)->startOfHour()->timestamp, $order->due_at->timestamp, 3600);
        Notification::assertSentOnDemand(OrderPlaced::class, fn (OrderPlaced $n, array $channels, AnonymousNotifiable $to): bool => $to->routes['mail'] === 'maria@example.com');
        Notification::assertSentOnDemand(OrderAdminAlert::class, fn ($n, $c, AnonymousNotifiable $to): bool => $to->routes['mail'] === ['team@example.com']);
    }

    public function test_the_order_form_rejects_bad_input(): void
    {
        $this->post('/order', $this->orderForm(['pages' => [1], 'payment' => 'stripe', 'target_language_id' => $this->spanish->id, 'terms' => null]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pages', 'payment', 'target_language_id', 'terms']);

        $this->post('/order', $this->orderForm(['files' => [UploadedFile::fake()->createWithContent('doc.php', '<?php echo 1;')], 'pages' => [1]]), ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors(['files.0']);

        $this->post('/order', $this->orderForm(['printed_copy' => '1']), ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors(['shipping_method', 'ship_address', 'ship_city', 'ship_zip', 'ship_country']);

        $this->assertSame(0, Order::query()->count());
    }

    public function test_the_live_price_uses_the_chosen_shipping_method(): void
    {
        $this->postJson('/quote', ['service' => 'certified', 'pages' => 1, 'printed_copy' => true, 'shipping_method' => 'international'])
            ->assertOk()->assertJsonPath('data.total', '81.95');
    }

    // ---------------------------------------------------------------- tracking page

    public function test_tracking_needs_the_number_and_email_and_releases_files_only_when_delivered(): void
    {
        $order = $this->paidOrder();
        $source = $order->sourceFiles()->first();
        $translation = $this->deliverable($order, OrderFileKind::Translation);

        $this->postJson('/track', ['order' => $order->number, 'email' => 'someone@example.com'])->assertNotFound();
        $this->get(route('track.download', [$order, $translation]))->assertForbidden();
        $this->postJson(route('track.notifications', $order), ['email' => 0, 'sms' => 0])->assertForbidden();

        $this->postJson('/track', ['order' => strtolower(str_replace('-', '', $order->number)), 'email' => 'MARIA@example.com'])
            ->assertOk()
            ->assertJsonPath('data.stage', 0)
            ->assertJsonPath('data.can_add_files', true)
            ->assertJsonPath('data.deliverables', [])
            ->assertJsonMissingPath('data.customer_phone');

        // Not delivered yet: nothing to download.
        $this->get(route('track.download', [$order, $translation]))->assertNotFound();

        $this->postJson(route('track.notifications', $order), ['email' => 0, 'sms' => 1])->assertOk()->assertJsonPath('notify_sms', false); // no phone on the order
        $this->assertFalse($order->fresh()->notify_email);

        $this->postJson(route('track.files', $order), ['files' => [$this->pdf('extra.pdf')]])->assertOk();
        $this->assertSame(2, $order->sourceFiles()->count());

        $order->forceFill(['status' => OrderStatus::Delivered, 'delivered_at' => now()])->save();
        $translation->forceFill(['released_at' => now()])->save();

        $this->postJson(route('track.files', $order), ['files' => [$this->pdf('late.pdf')]])->assertUnprocessable();
        $this->get(route('track.download', [$order, $translation]))->assertOk()->assertDownload($translation->name);
        $this->get(route('track.download', [$order, $source]))->assertNotFound();

        $other = $this->paidOrder();
        $this->get(route('track.download', [$other, $translation]))->assertForbidden();
    }

    // ---------------------------------------------------------------- admin pipeline

    public function test_admin_lists_and_moves_an_order_through_the_pipeline_with_notifications(): void
    {
        app(SettingService::class)->update('notifications', ['linguist_assigned_customer_email' => true], null);
        $order = $this->paidOrder();
        $admin = $this->admin(Role::MANAGER);
        $this->actingAs($admin, 'admin');

        $this->get('/admin/orders?tab=unassigned')->assertOk()->assertSee($order->number);
        $this->get('/admin/orders?tab=completed')->assertOk()->assertDontSee($order->number);
        $this->get('/admin/orders/'.$order->number)->assertOk()->assertSee('Customer documents')->assertSee('Mark as files checked');

        $this->post(route('admin.orders.advance', $order))->assertRedirect();
        $this->assertSame(OrderStatus::FilesChecked, $order->fresh()->status);

        $this->post(route('admin.orders.notes', $order), ['body' => 'Page 2 is blurry, asked for a new scan.'])->assertRedirect();
        $this->assertDatabaseHas('order_notes', ['order_id' => $order->id, 'admin_id' => $admin->id]);

        $linguist = $this->linguist();
        $this->post(route('admin.orders.assign', $order), [
            'linguist_id' => $linguist->id, 'source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id,
            'units' => 1, 'due_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $assignment = Assignment::query()->sole();
        $this->get('/admin/orders?tab=unassigned')->assertDontSee($order->number);

        $assignments = app(AssignmentService::class);
        $assignments->accept($assignment, $linguist);
        Notification::assertSentOnDemand(OrderLinguistAssigned::class);
        $assignments->start($assignment->fresh(), $linguist);
        $this->assertSame(OrderStatus::Translating, $order->fresh()->status);

        $translation = $assignments->upload($assignment->fresh(), $linguist, $this->pdf('translation.pdf'), OrderFileKind::Translation);
        $assignments->upload($assignment->fresh(), $linguist, $this->pdf('certificate.pdf'), OrderFileKind::Certificate);
        $assignments->deliver($assignment->fresh(), $linguist);
        $this->assertSame(OrderStatus::InReview, $order->fresh()->status);

        // The certificate is required for a certified translation.
        $this->post(route('admin.orders.deliver', $order), ['files' => [$translation->uuid]])->assertSessionHasErrors('files');

        $this->post(route('admin.orders.files', $order), ['kind' => 'certificate', 'file' => $this->pdf('team-certificate.pdf')])->assertRedirect()->assertSessionHasNoErrors();
        $teamCertificate = $order->files()->where('name', 'team-certificate.pdf')->sole();

        $this->post(route('admin.orders.deliver', $order), ['files' => [$translation->uuid, $teamCertificate->uuid]])->assertRedirect()->assertSessionHasNoErrors();
        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertEqualsCanonicalizing([$translation->id, $teamCertificate->id], $order->releasedFiles()->pluck('id')->all());
        $this->assertSame(AssignmentStatus::Completed, $assignment->fresh()->status);
        Notification::assertSentOnDemand(OrderDelivered::class, fn ($n, $c, AnonymousNotifiable $to): bool => $to->routes['mail'] === 'maria@example.com');

        // A revision reopens the linguist's work and sends the order back to translation.
        $this->post(route('admin.orders.revision', $order), ['body' => 'Spell the name as on the passport.', 'from_customer' => '1'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Translating, $order->fresh()->status);
        $this->assertSame(AssignmentStatus::RevisionRequested, $assignment->fresh()->status);
    }

    public function test_reassigning_needs_a_reason_and_cancelling_stops_the_work(): void
    {
        $order = $this->paidOrder();
        $this->actingAs($this->admin(Role::MANAGER), 'admin');
        $first = $this->linguist();
        $second = $this->linguist(['email' => 'second@example.com']);
        $form = fn (Linguist $l, array $extra = []): array => [
            'linguist_id' => $l->id, 'source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id,
            'units' => 1, 'due_at' => now()->addDay()->format('Y-m-d\TH:i'), ...$extra,
        ];

        $this->post(route('admin.orders.assign', $order), $form($first))->assertSessionHasNoErrors();
        $this->post(route('admin.orders.assign', $order), $form($second))->assertSessionHasErrors('reassign_reason');
        $this->post(route('admin.orders.assign', $order), $form($second, ['reassign_reason' => 'First linguist is away']))->assertSessionHasNoErrors();
        $this->assertSame([AssignmentStatus::Cancelled, AssignmentStatus::Offered], Assignment::query()->orderBy('id')->get()->pluck('status')->all());

        $this->post(route('admin.orders.cancel', $order), ['body' => 'Customer asked to cancel'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(0, Assignment::query()->active()->count());
        $this->post(route('admin.orders.advance', $order))->assertSessionHasErrors('status');
    }

    public function test_order_pages_need_the_orders_permission(): void
    {
        $order = $this->paidOrder();
        $this->get('/admin/orders')->assertRedirect('/admin/login');

        $role = Role::query()->create(['name' => 'Content only', 'slug' => 'content-only']);
        $role->permissions()->sync(\App\Models\Permission::query()->where('slug', 'content.manage')->pluck('id'));
        $this->actingAs($this->admin('content-only'), 'admin');
        $this->get('/admin/orders')->assertForbidden();
        $this->get('/admin/orders/'.$order->number)->assertForbidden();
        $this->post(route('admin.orders.advance', $order))->assertForbidden();
        $this->get('/admin/quotes')->assertForbidden();
        $this->get('/admin/shipping')->assertForbidden();
    }

    // ---------------------------------------------------------------- quotes

    public function test_a_quote_is_sent_accepted_and_paid_from_its_private_link(): void
    {
        $this->actingAs($this->admin(Role::MANAGER), 'admin');
        $this->post('/admin/quotes', [
            'customer_name' => 'Ana Ruiz', 'customer_email' => 'ANA@example.com', 'service_type' => 'certified',
            'source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id, 'quantity' => 40,
            'turnaround_hours' => 96, 'valid_until' => now()->addWeek()->format('Y-m-d'),
            'lines' => [['label' => 'Certified translation, 40 pages', 'amount' => '720'], ['label' => 'Formatting', 'amount' => '30.50'], ['label' => '', 'amount' => '']],
            'files' => [$this->pdf('contract.pdf')],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $quote = Quote::query()->sole();
        $this->assertSame(75050, $quote->total_cents);
        $this->assertSame(QuoteStatus::Draft, $quote->status);

        $url = null;
        $this->post(route('admin.quotes.send', $quote))->assertRedirect();
        Notification::assertSentOnDemand(QuoteSent::class, function (QuoteSent $n, array $c, AnonymousNotifiable $to) use (&$url): bool {
            $url = $n->toMail($to)->actionUrl;

            return $to->routes['mail'] === 'ana@example.com';
        });
        $this->assertNotNull($quote->fresh()->token_hash);
        $this->assertStringNotContainsString((string) $quote->fresh()->token_hash, (string) $url);

        auth('admin')->logout();
        $this->get('/quotes/'.str_repeat('a', 48))->assertNotFound();
        $this->get($url)->assertOk()->assertSee('Accept and pay')->assertSee('$750.50');
        $path = parse_url($url, PHP_URL_PATH);
        $this->post($path, ['payment' => 'bank_transfer'])->assertSessionHasErrors('terms');
        $this->post($path, ['payment' => 'bank_transfer', 'terms' => '1'])->assertRedirect($path)->assertSessionHas('bank');

        $order = Order::query()->sole();
        $this->assertSame($quote->id, $order->quote_id);
        $this->assertSame(75050, $order->total_cents);
        $this->assertSame(96, $order->details['turnaround_hours']);
        $this->assertSame(1, $order->sourceFiles()->count());
        $this->assertSame(QuoteStatus::Accepted, $quote->fresh()->status);
        $this->assertSame(OrderPaymentStatus::AwaitingTransfer, $order->payment_status);

        // Accepting again reuses the order.
        $this->post($path, ['payment' => 'bank_transfer', 'terms' => '1'])->assertRedirect();
        $this->assertSame(1, Order::query()->count());
    }

    public function test_cancelled_or_expired_quotes_cannot_be_accepted(): void
    {
        $this->actingAs($this->admin(Role::MANAGER), 'admin');
        $this->post('/admin/quotes', [
            'customer_name' => 'Ana Ruiz', 'customer_email' => 'ana@example.com', 'service_type' => 'standard',
            'source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id, 'quantity' => 9000,
            'turnaround_hours' => 72, 'valid_until' => now()->format('Y-m-d'), 'lines' => [['label' => 'Total', 'amount' => '0']],
        ])->assertSessionHasErrors('lines');

        $quote = new Quote(['customer_name' => 'Ana', 'customer_email' => 'ana@example.com', 'service_type' => 'standard', 'source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id, 'quantity' => 900, 'turnaround_hours' => 24, 'valid_until' => now()->subDay()]);
        $token = str_repeat('b', 48);
        $quote->forceFill(['reference' => 'Q-100001', 'lines' => [['label' => 'Total', 'amount_cents' => 9000]], 'total_cents' => 9000, 'status' => QuoteStatus::Sent, 'token_hash' => hash('sha256', $token)])->save();

        auth('admin')->logout();
        $this->get('/quotes/'.$token)->assertOk()->assertSee('This quote has expired');
        $this->post('/quotes/'.$token, ['payment' => 'bank_transfer', 'terms' => '1'])->assertSessionHasErrors('quote');
        $this->assertSame(0, Order::query()->count());
    }

    // ---------------------------------------------------------------- shipping

    public function test_shipments_need_tracking_to_ship_and_follow_their_statuses(): void
    {
        $this->post('/order', $this->orderForm(['printed_copy' => '1', 'shipping_method' => 'priority', 'ship_address' => '1 Main St', 'ship_city' => 'Austin', 'ship_zip' => '73301', 'ship_country' => 'United States']), ['Accept' => 'application/json'])->assertCreated();
        $shipment = Order::query()->sole()->shipment;
        $this->actingAs($this->admin(Role::MANAGER), 'admin');
        $address = ['recipient_name' => 'Maria Lopez', 'address_line' => '1 Main St', 'city' => 'Austin', 'postal_code' => '73301', 'country' => 'United States'];

        $this->get('/admin/shipping')->assertOk()->assertSee($shipment->order->number);
        $this->get(route('admin.shipping.edit', $shipment))->assertOk();
        $this->put(route('admin.shipping.update', $shipment), [...$address, 'status' => 'shipped'])->assertSessionHasErrors('status'); // pending -> ready first
        $this->put(route('admin.shipping.update', $shipment), [...$address, 'status' => 'ready'])->assertSessionHasNoErrors();
        $this->put(route('admin.shipping.update', $shipment), [...$address, 'status' => 'shipped'])->assertSessionHasErrors('tracking_number');
        $this->put(route('admin.shipping.update', $shipment), [...$address, 'status' => 'shipped', 'courier' => 'USPS', 'tracking_number' => '9400 1000', 'tracking_url' => 'javascript:alert(1)'])->assertSessionHasErrors('tracking_url');
        $this->put(route('admin.shipping.update', $shipment), [...$address, 'status' => 'shipped', 'courier' => 'USPS', 'tracking_number' => '9400 1000'])->assertSessionHasNoErrors();

        $shipment->refresh();
        $this->assertSame(ShipmentStatus::Shipped, $shipment->status);
        $this->assertNotNull($shipment->shipped_at);
        $this->assertDatabaseHas('activity_logs', ['event' => 'shipment.updated']);
    }

    // ---------------------------------------------------------------- SMS

    public function test_texts_are_queued_only_when_sms_and_the_customer_allow_it(): void
    {
        Bus::fake([SendSmsMessage::class]);
        $order = $this->paidOrder(['customer_phone' => '+1 512 555 0100', 'notify_sms' => true]);
        app(SettingService::class)->update('sms', ['enabled' => true, 'event_order_delivered' => true], null);

        app(\App\Services\Orders\OrderNotifier::class)->delivered($order);
        Bus::assertDispatched(SendSmsMessage::class, fn (SendSmsMessage $job): bool => $job->to === '+1 512 555 0100' && str_contains($job->body, $order->number));

        $quiet = $this->paidOrder(['customer_phone' => '+1 512 555 0101', 'notify_sms' => false]);
        app(\App\Services\Orders\OrderNotifier::class)->delivered($quiet);
        Bus::assertDispatchedTimes(SendSmsMessage::class, 1);
    }

    // ---------------------------------------------------------------- helpers

    /** @return array<string, mixed> */
    private function orderForm(array $overrides = []): array
    {
        return array_filter([
            'service' => 'certified',
            'source_language_id' => $this->spanish->id,
            'target_language_id' => $this->english->id,
            'purpose' => 'immigration',
            'files' => [$this->pdf('birth-certificate.pdf'), $this->pdf('passport.pdf')],
            'pages' => [1, 1],
            'full_name' => 'Maria Lopez',
            'email' => 'Maria@Example.com',
            'payment' => 'bank_transfer',
            'terms' => '1',
            ...$overrides,
        ], fn ($v): bool => $v !== null);
    }

    /** A paid order (Received) with one customer document. */
    private function paidOrder(array $attributes = []): Order
    {
        $order = Order::factory()->create([
            'customer_email' => 'maria@example.com', 'quantity' => 1,
            'source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id, ...$attributes,
        ]);
        $order->forceFill(['status' => OrderStatus::Received, 'payment_status' => OrderPaymentStatus::Paid, 'paid_cents' => $order->total_cents, 'paid_at' => now(), 'placed_at' => now(), 'due_at' => now()->addDay(), 'payment_gateway' => PaymentGateway::BankTransfer])->save();
        app(OrderFileService::class)->store($order, $this->pdf('source.pdf'), OrderFileKind::Source, null, null, ['pages' => 1]);

        return $order;
    }

    private function deliverable(Order $order, OrderFileKind $kind): OrderFile
    {
        return app(OrderFileService::class)->store($order, $this->pdf($kind->value.'.pdf'), $kind, $this->admin());
    }

    private function pdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << >>\n%%EOF\n");
    }

    private function linguist(array $attributes = []): Linguist
    {
        $linguist = Linguist::factory()->status(LinguistStatus::Approved)->create($attributes);
        $linguist->forceFill([
            'page_rate_micros' => 120_000, 'word_rate_micros' => 400, 'weekly_capacity_pages' => 30, 'is_available' => true,
            'payout_method' => PayoutMethod::PayPal, 'payout_details' => ['email' => 'pay@example.com'],
        ])->save();
        $linguist->languagePairs()->create(['source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id]);

        return $linguist;
    }
}
