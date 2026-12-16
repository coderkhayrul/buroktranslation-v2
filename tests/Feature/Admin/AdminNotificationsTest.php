<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\AdminNotificationType;
use App\Enums\AdminPermission;
use App\Enums\OrderStatus;
use App\Models\Admin;
use App\Models\Language;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Admin\AdminNotificationService;
use App\Services\Orders\OrderStatusService;
use App\Services\Reviews\ReviewService;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;

/** The admin topbar bell: events record notifications, each admin sees and reads only their own. */
class AdminNotificationsTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_events_notify_the_admins_allowed_to_act_on_them(): void
    {
        $super = $this->admin();
        $support = $this->admin(Role::SUPPORT_REVIEWER);
        $dashboardOnly = $this->admin('dashboard-only', ['role_id' => $this->customRole([AdminPermission::DashboardView])]);
        $inactive = $this->admin(Role::SUPER_ADMIN, ['is_active' => false]);

        // A contact inquiry: support.view.
        $this->postJson('/contact', ['name' => 'Sofia Reyes', 'email' => 'sofia@example.com', 'subject' => 'Quote', 'message' => 'I need a birth certificate translated.'])->assertCreated();

        // A linguist application: linguists.view.
        $spanish = Language::query()->create(['name_en' => 'Spanish', 'name_native' => 'Español', 'code' => 'es', 'is_active' => true]);
        $english = Language::query()->create(['name_en' => 'English', 'name_native' => 'English', 'code' => 'en', 'is_active' => true]);
        $this->postJson('/translator/apply', [
            'full_name' => 'Ana Lopez', 'email' => 'ana@example.com', 'country' => 'Spain',
            'pairs' => [['source_language_id' => $spanish->id, 'target_language_id' => $english->id]],
            'experience' => '6_10', 'weekly_hours' => '20', 'specializations' => ['legal'], 'consent' => '1',
            'cv' => UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << >>\n%%EOF\n"),
        ])->assertCreated();

        // An order is paid: orders.view.
        $customer = User::factory()->create(['first_name' => 'Maria', 'last_name' => 'Torres']);
        $order = Order::factory()->forUser($customer)->create(['source_language_id' => $spanish->id, 'target_language_id' => $english->id, 'total_cents' => 6600]);
        $order->forceFill(['status' => OrderStatus::PendingPayment])->save();
        app(OrderStatusService::class)->markPaid($order->refresh());

        // A review waiting for moderation: customers.view.
        $order->forceFill(['status' => OrderStatus::Delivered, 'delivered_at' => now()])->save();
        app(ReviewService::class)->submit($order->refresh(), $customer, ['rating' => 5, 'title' => 'Great', 'body' => 'Fast and accepted by USCIS.']);

        $types = fn (Admin $admin): array => $admin->notifications()->pluck('type')->sort()->values()->all();
        $all = collect([AdminNotificationType::ContactMessage, AdminNotificationType::LinguistApplication, AdminNotificationType::OrderPaid, AdminNotificationType::ReviewPending])->map->value->sort()->values()->all();

        $this->assertSame($all, $types($super));
        $this->assertSame($all, $types($support)); // the support role holds all four permissions
        $this->assertSame([], $types($dashboardOnly));
        $this->assertSame([], $types($inactive));

        $paid = $super->notifications()->where('type', AdminNotificationType::OrderPaid->value)->sole();
        $this->assertSame('New paid order :strong from Maria Torres, $66.00.', $paid->data['message']);
        $this->assertSame($order->number, $paid->data['strong']);
        $this->assertSame(route('admin.orders.show', $order, false), $paid->data['url']);
    }

    public function test_the_topbar_shows_the_latest_notifications_and_the_exact_unread_count(): void
    {
        $admin = $this->admin();
        $other = $this->admin();

        $this->actingAs($admin, 'admin')->get('/admin')->assertOk()
            ->assertDontSee('id="notifDot"', false)
            ->assertSee('No new notifications');

        $service = app(AdminNotificationService::class);
        $service->notify(AdminNotificationType::ContactMessage, 'New message from :strong: Quote', 'Sofia <Reyes>', '/admin/messages/1');
        $this->travel(1)->seconds();
        $service->notify(AdminNotificationType::ReviewPending, 'New 5-star review from :strong is waiting for moderation.', 'Arif H.', '/admin/reviews/1');
        $this->travel(1)->seconds();
        $service->notify(AdminNotificationType::OrderAwaitingTransfer, 'New order :strong is waiting for a bank transfer.', 'BT-123456', '/admin/orders/BT-123456');
        $admin->notifications()->where('type', AdminNotificationType::ReviewPending->value)->update(['read_at' => now()]);

        $this->get('/admin')->assertOk()
            ->assertSee('<span class="tb-dot" id="notifDot">2</span>', false)
            ->assertSee('aria-label="Notifications, 2 unread"', false)
            ->assertSee('New message from <strong>Sofia &lt;Reyes&gt;</strong>: Quote', false) // escaped, bold part included
            ->assertSee('<span class="notif-icon warn"><i class="fa-solid fa-building-columns"></i></span>', false)
            ->assertDontSee('No new notifications');

        $this->getJson(route('admin.notifications.index'))->assertOk()
            ->assertJsonPath('unread', 2)
            ->assertJsonCount(3, 'items')
            ->assertJsonPath('items.0.strong', 'BT-123456')
            ->assertJsonPath('items.0.unread', true)
            ->assertJsonPath('items.0.tone', 'warn')
            ->assertJsonPath('items.0.time', '0 seconds ago');

        $this->assertSame(3, $other->notifications()->count()); // each admin has their own copy
    }

    public function test_marking_one_and_all_as_read(): void
    {
        $admin = $this->admin();
        $other = $this->admin();
        $service = app(AdminNotificationService::class);
        $service->notify(AdminNotificationType::ContactMessage, 'New message from :strong.', 'Sofia', '/admin/messages/7');
        $service->notify(AdminNotificationType::ReviewPending, 'New review from :strong.', 'Arif', '/admin/reviews/3');

        $mine = $admin->notifications()->where('type', AdminNotificationType::ContactMessage->value)->sole();
        $theirs = $other->notifications()->first();

        $this->actingAs($admin, 'admin');
        $this->postJson(route('admin.notifications.read', $mine->id))->assertOk()->assertJson(['url' => '/admin/messages/7', 'unread' => 1]);
        $this->assertNotNull($mine->refresh()->read_at);

        // Someone else's notification is not found, and stays unread.
        $this->postJson(route('admin.notifications.read', $theirs->id))->assertNotFound();
        $this->assertNull($theirs->refresh()->read_at);

        // A plain form post goes straight to the target.
        $review = $admin->notifications()->where('type', AdminNotificationType::ReviewPending->value)->sole();
        $this->post(route('admin.notifications.read', $review->id))->assertRedirect('/admin/reviews/3');

        $service->notify(AdminNotificationType::ContactMessage, 'New message from :strong.', 'Ken', '/admin/messages/8');
        $this->postJson(route('admin.notifications.read-all'))->assertOk()->assertJson(['unread' => 0]);
        $this->assertSame(0, $admin->unreadNotifications()->count());
        $this->assertSame(3, $other->unreadNotifications()->count());
    }

    public function test_guests_customers_and_linguists_cannot_reach_admin_notifications(): void
    {
        $admin = $this->admin();
        app(AdminNotificationService::class)->notify(AdminNotificationType::ContactMessage, 'New message from :strong.', 'Sofia', '/admin/messages/1');
        $id = (string) DatabaseNotification::query()->value('id');

        $this->getJson(route('admin.notifications.index'))->assertUnauthorized();
        $this->postJson(route('admin.notifications.read', $id))->assertUnauthorized();
        $this->postJson(route('admin.notifications.read-all'))->assertUnauthorized();
        $this->get(route('admin.notifications.index'))->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create(), 'web');
        $this->getJson(route('admin.notifications.index'))->assertUnauthorized();
        $this->postJson(route('admin.notifications.read-all'))->assertUnauthorized();

        $this->assertSame(1, $admin->unreadNotifications()->count());
    }

    /** @param list<AdminPermission> $permissions */
    private function customRole(array $permissions): int
    {
        $role = Role::query()->create(['name' => 'Dashboard only', 'slug' => 'dashboard-only', 'description' => 'Test role']);
        $role->permissions()->sync(Permission::query()->whereIn('slug', array_map(fn (AdminPermission $p): string => $p->value, $permissions))->pluck('id'));

        return $role->id;
    }
}
