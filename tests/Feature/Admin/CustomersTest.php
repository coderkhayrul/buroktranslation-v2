<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\AccountType;
use App\Enums\BusinessAccountStatus;
use App\Enums\CustomerStatus;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Enums\TeamRole;
use App\Models\BusinessAccount;
use App\Models\Order;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use App\Services\Reviews\ReviewService;
use Illuminate\Support\Facades\Notification;

/** Phase 9 admin: customers, business accounts and review moderation. */
class CustomersTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    // ---------------------------------------------------------------- customers

    public function test_customers_are_listed_searched_and_filtered(): void
    {
        $maria = User::factory()->create(['first_name' => 'Maria', 'last_name' => 'Lopez', 'email' => 'maria@example.com']);
        User::factory()->business()->create(['first_name' => 'Ken', 'last_name' => 'Ito', 'company_name' => 'Acme Legal']);
        $this->paidOrder($maria, 4400);

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.customers.index'))->assertOk()->assertSee('Maria Lopez')->assertSee('Ken Ito');

        $this->get(route('admin.customers.index', ['q' => 'maria lopez']))->assertOk()->assertSee('Maria Lopez')->assertDontSee('Ken Ito');
        $this->get(route('admin.customers.index', ['tab' => 'business']))->assertOk()->assertSee('Ken Ito')->assertDontSee('Maria Lopez');
        $this->get(route('admin.customers.show', $maria))->assertOk()->assertSee('maria@example.com')->assertSee('$44.00');
    }

    public function test_a_suspended_customer_is_signed_out_and_cannot_log_in_again(): void
    {
        $customer = User::factory()->create(['email' => 'ana@example.com']);
        $this->actingAs($customer, 'web')->get(route('account.dashboard'))->assertOk();

        $this->actingAs($this->admin(Role::MANAGER), 'admin')
            ->patch(route('admin.customers.status', $customer), ['status' => 'suspended', 'reason' => 'Chargeback fraud'])
            ->assertRedirect();
        $this->assertSame(CustomerStatus::Suspended, $customer->fresh()->status);

        $this->actingAs($customer->fresh(), 'web')->get(route('account.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest('web');
        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'Password123'])->assertSessionHasErrors();
        $this->assertGuest('web');

        $this->actingAs($this->admin(Role::MANAGER, ['email' => 'm2@example.com']), 'admin')
            ->patch(route('admin.customers.status', $customer), ['status' => 'active'])->assertRedirect();
        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'Password123'])->assertRedirect(route('account.dashboard'));
    }

    public function test_support_can_view_customers_but_not_change_them(): void
    {
        config(['features.business_accounts' => true]); // switched off by default (config/features.php)
        $customer = User::factory()->create();
        $support = $this->admin(Role::SUPPORT_REVIEWER);

        $this->actingAs($support, 'admin')->get(route('admin.customers.show', $customer))->assertOk();
        $this->patch(route('admin.customers.status', $customer), ['status' => 'suspended'])->assertForbidden();
        $this->post(route('admin.business-accounts.store'), $this->businessForm(['owner_email' => $customer->email]))->assertForbidden();
        $this->assertSame(CustomerStatus::Active, $customer->fresh()->status);
    }

    // ---------------------------------------------------------------- business accounts

    public function test_an_admin_turns_a_customer_into_a_business_owner_with_rates_and_net_terms(): void
    {
        config(['features.business_accounts' => true]); // switched off by default (config/features.php)
        $owner = User::factory()->create(['email' => 'boss@acme.test']);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.business-accounts.store'), $this->businessForm(['owner_email' => 'BOSS@acme.test']))
            ->assertRedirect();

        $account = BusinessAccount::query()->sole();
        $this->assertSame(1800, $account->page_rate_cents);
        $this->assertSame(800, $account->word_rate_micros);
        $this->assertTrue($account->canOrderOnAccount());
        $this->assertSame(45, $account->net_terms_days);
        $owner->refresh();
        $this->assertSame($account->id, $owner->business_account_id);
        $this->assertSame(TeamRole::Owner, $owner->team_role);
        $this->assertSame(AccountType::Business, $owner->account_type);

        $this->get(route('admin.business-accounts.index'))->assertOk()->assertSee('Acme Legal');
        $this->get(route('admin.business-accounts.show', $account))->assertOk()->assertSee('boss@acme.test')->assertSee('Net-45');

        // The owner can't be added to a second company.
        $this->post(route('admin.business-accounts.store'), $this->businessForm(['owner_email' => 'boss@acme.test', 'name' => 'Other']))
            ->assertSessionHasErrors('owner_email');
    }

    public function test_seats_cannot_drop_below_the_people_already_on_the_team(): void
    {
        config(['features.business_accounts' => true]); // switched off by default (config/features.php)
        $owner = User::factory()->business()->create();
        $account = $owner->businessAccount;
        $member = User::factory()->create();
        $member->forceFill(['business_account_id' => $account->id, 'team_role' => TeamRole::Member])->save();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.business-accounts.update', $account), $this->businessForm(['seat_limit' => 1]))
            ->assertSessionHasErrors('seat_limit');

        $this->put(route('admin.business-accounts.update', $account), $this->businessForm(['seat_limit' => 3, 'name' => 'Renamed Co', 'status' => 'suspended']))
            ->assertRedirect();
        $account->refresh();
        $this->assertSame(3, $account->seat_limit);
        $this->assertSame(BusinessAccountStatus::Suspended, $account->status);
        $this->assertSame('Renamed Co', $member->fresh()->company_name);

        $this->delete(route('admin.business-accounts.members.destroy', [$account, $member]))->assertRedirect();
        $this->assertNull($member->fresh()->business_account_id);
        $this->delete(route('admin.business-accounts.members.destroy', [$account, $owner]))->assertSessionHasErrors('member');
    }

    // ---------------------------------------------------------------- reviews

    public function test_reviews_wait_for_approval_then_can_be_featured_replied_to_and_hidden(): void
    {
        $customer = User::factory()->create(['first_name' => 'Sofia', 'last_name' => 'Rossi']);
        $review = $this->review($customer, ['title' => 'Accepted by USCIS', 'rating' => 5]);
        $this->assertSame(ReviewStatus::Pending, $review->status);
        $this->assertSame('Sofia R.', $review->author_name);
        $this->assertSame(0, Review::query()->published()->count());

        $admin = $this->admin(Role::MANAGER);
        $this->actingAs($admin, 'admin')->get(route('admin.reviews.index'))->assertOk()->assertSee('Accepted by USCIS');

        // Featuring needs a published review.
        $this->post(route('admin.reviews.moderate', $review), ['action' => 'feature'])->assertSessionHasErrors();

        $this->post(route('admin.reviews.moderate', $review), ['action' => 'approve'])->assertRedirect();
        $this->post(route('admin.reviews.moderate', $review), ['action' => 'feature'])->assertRedirect();
        $this->post(route('admin.reviews.reply', $review), ['reply' => 'Thank you, Sofia!'])->assertRedirect();

        $review->refresh();
        $this->assertSame(ReviewStatus::Approved, $review->status);
        $this->assertTrue($review->is_featured);
        $this->assertSame('Thank you, Sofia!', $review->reply);
        $this->assertSame($admin->id, $review->replied_by_admin_id);
        $this->assertSame(1, Review::query()->featured()->count());

        $this->post(route('admin.reviews.moderate', $review), ['action' => 'hide'])->assertRedirect();
        $review->refresh();
        $this->assertSame(ReviewStatus::Hidden, $review->status);
        $this->assertFalse($review->is_featured);
        $this->assertSame(0, Review::query()->published()->count());
    }

    public function test_support_can_read_reviews_but_not_moderate_them(): void
    {
        $review = $this->review(User::factory()->create());

        $this->actingAs($this->admin(Role::SUPPORT_REVIEWER), 'admin')->get(route('admin.reviews.show', $review))->assertOk();
        $this->post(route('admin.reviews.moderate', $review), ['action' => 'approve'])->assertForbidden();
        $this->post(route('admin.reviews.reply', $review), ['reply' => 'Hi'])->assertForbidden();
        $this->assertSame(ReviewStatus::Pending, $review->fresh()->status);
    }

    // ---------------------------------------------------------------- helpers

    /** @param array<string, mixed> $overrides */
    private function businessForm(array $overrides = []): array
    {
        return [
            'name' => 'Acme Legal', 'billing_email' => 'ap@acme.test', 'page_rate' => '18.00', 'word_rate' => '0.08',
            'net_terms' => '1', 'net_terms_days' => '45', 'seat_limit' => '5', 'status' => 'active', ...$overrides,
        ];
    }

    private function paidOrder(User $user, int $cents): Order
    {
        $order = Order::factory()->forUser($user)->create(['subtotal_cents' => $cents, 'total_cents' => $cents]);
        $order->forceFill(['status' => OrderStatus::Received, 'payment_status' => OrderPaymentStatus::Paid, 'paid_cents' => $cents, 'paid_at' => now(), 'placed_at' => now()])->save();

        return $order;
    }

    /** @param array<string, mixed> $data */
    private function review(User $user, array $data = []): Review
    {
        $order = $this->paidOrder($user, 2200);
        $order->forceFill(['status' => OrderStatus::Delivered, 'delivered_at' => now()])->save();

        return app(ReviewService::class)->submit($order, $user, [
            'rating' => 4, 'title' => 'Great service', 'body' => 'Quick turnaround and the translation was accepted first time.', ...$data,
        ]);
    }
}
