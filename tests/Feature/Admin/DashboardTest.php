<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\AssignmentStatus;
use App\Enums\LinguistStatus;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Enums\ServiceType;
use App\Models\Language;
use App\Models\Linguist;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

class DashboardTest extends AdminTestCase
{
    private Language $spanish;

    private Language $english;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->travelTo(now()->setDate(2026, 12, 17)->setTime(12, 0));
        $this->spanish = Language::query()->create(['name_en' => 'Spanish', 'name_native' => 'Español', 'code' => 'es', 'is_active' => true]);
        $this->english = Language::query()->create(['name_en' => 'English', 'name_native' => 'English', 'code' => 'en', 'is_active' => true]);
    }

    public function test_the_dashboard_renders_live_figures_and_lists(): void
    {
        $this->paidOrder(['total_cents' => 6600, 'quantity' => 3], now()->subHours(2));
        $delivered = $this->paidOrder(['total_cents' => 4400, 'quantity' => 2, 'customer_name' => 'Arif Hossain'], now()->subDays(3));
        $delivered->forceFill(['status' => OrderStatus::Delivered, 'delivered_at' => now()->subDays(2), 'due_at' => now()->subDays(1)])->save();
        $this->paidOrder(['customer_name' => 'Urgent Customer'], now()->subDay(), ['due_at' => now()->addHours(2)]);
        Review::query()->forceCreate(['order_id' => $delivered->id, 'rating' => 4, 'title' => 'Good', 'body' => 'Every course name was correct.', 'author_name' => 'Arif H.', 'status' => ReviewStatus::Approved]);

        $response = $this->actingAs($this->admin(), 'admin')->get('/admin')->assertOk();

        $response->assertSee('id="dashData"', false)
            ->assertSee('1 order is due in less than 3 hours')
            ->assertSee('Every course name was correct.')
            ->assertSee('Arif H.')
            ->assertSee('Job queue')
            ->assertSee('Payment gateways')
            ->assertSee('None enabled')
            ->assertDontSee('Elena Márquez'); // no demo data left
        $this->assertSame('4.0', $response->viewData('initial')['mini']['rating']);
        $this->assertSame('24.0 h', $response->viewData('initial')['mini']['turnaround']);
        $this->assertSame(1, $response->viewData('risk')['count']);

        $pipeline = collect($response->viewData('pipeline'))->pluck('count', 'label');
        $this->assertSame(2, $pipeline['Unassigned']);
        $this->assertSame(0, $pipeline['Delivered today']);

        $this->get('/admin/dashboard')->assertRedirect('/admin');
    }

    public function test_range_data_aggregates_revenue_orders_pages_and_on_time_rate(): void
    {
        $this->paidOrder(['total_cents' => 6600, 'quantity' => 3], now()->subHour());
        $this->paidOrder(['total_cents' => 2200], now()->subDays(10));
        $this->paidOrder(['total_cents' => 9900], now()->subDays(40)); // previous 30-day window
        $late = $this->paidOrder(['total_cents' => 4400, 'quantity' => 2], now()->subDays(5));
        $late->forceFill(['status' => OrderStatus::Delivered, 'due_at' => now()->subDays(4), 'delivered_at' => now()->subDays(3), 'refunded_cents' => 400])->save();
        $onTime = $this->paidOrder(['total_cents' => 2200, 'service_type' => ServiceType::Standard, 'quantity' => 600], now()->subDays(5));
        $onTime->forceFill(['status' => OrderStatus::Delivered, 'due_at' => now()->subDays(1), 'delivered_at' => now()->subDays(2), 'business_account_id' => null])->save();

        $this->actingAs($this->admin(), 'admin');

        $month = $this->getJson('/admin/dashboard/data?range=30d')->assertOk()->json('data');
        $this->assertSame('$150', $month['kpi']['revenue']['v']);          // 66 + 22 + 44 + 22, less a $4 refund
        $this->assertSame('4', $month['kpi']['orders']['v']);
        $this->assertEquals(300.0, $month['kpi']['orders']['d']);             // 4 vs 1 in the 30 days before
        $this->assertSame('5', $month['kpi']['pages']['v']);               // 2 certified pages + 600 words = 3 pages
        $this->assertSame('50.0%', $month['kpi']['ontime']['v']);
        $this->assertCount(30, $month['labels']);
        $this->assertEquals(150.0, array_sum($month['rev']));
        $this->assertSame([['Spanish to English', 4]], $month['pairs']);
        $this->assertEquals(128.0, $month['mix'][0]['v']);                    // certified
        $this->assertEquals(22.0, $month['mix'][1]['v']);                     // standard

        $today = $this->getJson('/admin/dashboard/data?range=today')->assertOk()->json('data');
        $this->assertSame('$66', $today['kpi']['revenue']['v']);
        $this->assertCount(24, $today['labels']);
        $this->assertEquals(66.0, $today['rev'][11]);                         // 11:00-12:00

        $year = $this->getJson('/admin/dashboard/data?range=12m')->assertOk()->json('data');
        $this->assertSame('5', $year['kpi']['orders']['v']);
        $this->assertCount(12, $year['labels']);
        $this->assertNull($year['kpi']['orders']['d']);                     // nothing the year before

        $this->getJson('/admin/dashboard/data?range=forever')->assertUnprocessable()->assertJsonValidationErrors('range');
    }

    public function test_the_orders_table_filters_searches_and_pages_on_the_server(): void
    {
        $unassigned = $this->paidOrder(['customer_name' => 'Maria Torres'], now()->subHour());
        $done = $this->paidOrder(['customer_name' => 'Kenji Tanaka'], now()->subDays(2));
        $done->forceFill(['status' => OrderStatus::Delivered, 'delivered_at' => now()->subDay()])->save();
        Order::factory()->create(['customer_name' => 'Not Paid Yet']); // pending payment: not on the dashboard

        $this->actingAs($this->admin(), 'admin');

        $all = $this->getJson('/admin/dashboard/orders')->assertOk();
        $all->assertJsonPath('meta.total', 2)->assertJsonPath('counts', ['all' => 2, 'new' => 1, 'progress' => 0, 'delivered' => 1]);

        $this->getJson('/admin/dashboard/orders?filter=new')->assertOk()
            ->assertJsonPath('data.0.number', $unassigned->number)
            ->assertJsonPath('data.0.status.label', 'Unassigned')
            ->assertJsonPath('data.0.due', '24h 00m')
            ->assertJsonPath('data.0.source', 'Spanish');

        $this->getJson('/admin/dashboard/orders?filter=delivered')->assertOk()->assertJsonPath('data.0.due', 'Delivered')->assertJsonCount(1, 'data');
        $this->getJson('/admin/dashboard/orders?q=kenji')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.customer_name', 'Kenji Tanaka')->assertJsonPath('counts.all', 1);
        $this->getJson('/admin/dashboard/orders?filter=bogus')->assertUnprocessable();

        foreach (range(1, 11) as $i) {
            $this->paidOrder([], now()->subMinutes($i));
        }
        $this->getJson('/admin/dashboard/orders?page=2')->assertOk()->assertJsonPath('meta.current_page', 2)->assertJsonPath('meta.last_page', 2)->assertJsonCount(3, 'data');
    }

    public function test_the_csv_export_streams_the_range_and_neutralises_formulas(): void
    {
        $order = $this->paidOrder(['customer_name' => '=HYPERLINK("http://evil")', 'total_cents' => 2200], now()->subDays(3));
        $old = $this->paidOrder([], now()->subDays(60));

        $response = $this->actingAs($this->admin(), 'admin')->get('/admin/dashboard/export?range=30d')->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Order,Customer,Email,From,To,Service,Amount,Status,Due', $csv);
        $this->assertStringContainsString($order->number, $csv);
        $this->assertStringContainsString('"\'=HYPERLINK(""http://evil"")"', $csv);
        $this->assertStringContainsString('22.00', $csv);
        $this->assertStringNotContainsString($old->number, $csv);
    }

    public function test_bulk_assign_offers_each_selected_order_and_reports_the_ones_it_skipped(): void
    {
        $linguist = $this->linguist();
        $first = $this->paidOrder([], now()->subHour());
        $second = $this->paidOrder([], now()->subHours(2));
        $delivered = $this->paidOrder([], now()->subDays(2));
        $delivered->forceFill(['status' => OrderStatus::Delivered, 'delivered_at' => now()])->save();

        $this->actingAs($this->admin(), 'admin');

        $this->postJson('/admin/dashboard/bulk-assign', ['orders' => [strtolower($first->number), $second->number, $delivered->number], 'linguist_id' => $linguist->id])
            ->assertOk()
            ->assertJsonPath('assigned', [$first->number, $second->number])
            ->assertJsonPath("failed.{$delivered->number}", 'Only paid orders that are not finished can be assigned.')
            ->assertJsonPath('message', '2 orders offered to '.$linguist->fullName().'.');

        $this->assertSame(AssignmentStatus::Offered, $first->assignments()->sole()->status);
        $this->assertSame($first->due_at->toDateTimeString(), $first->assignments()->sole()->due_at->toDateTimeString());
        $this->assertSame(120_000, $second->assignments()->sole()->rate_micros);

        $this->postJson('/admin/dashboard/bulk-assign', ['orders' => [$first->number], 'linguist_id' => $linguist->id])
            ->assertUnprocessable()
            ->assertJsonPath("failed.{$first->number}", 'Already has a linguist. Reassign it from the order page.');

        $pending = Linguist::factory()->create();
        $this->postJson('/admin/dashboard/bulk-assign', ['orders' => [$second->number], 'linguist_id' => $pending->id])->assertUnprocessable()->assertJsonValidationErrors('linguist_id');
        $this->postJson('/admin/dashboard/bulk-assign', ['orders' => [], 'linguist_id' => $linguist->id])->assertUnprocessable()->assertJsonValidationErrors('orders');
    }

    public function test_admins_without_order_permissions_see_the_dashboard_but_not_orders(): void
    {
        $role = Role::query()->create(['name' => 'Viewer', 'slug' => 'viewer']);
        $role->permissions()->sync(Permission::query()->where('slug', 'dashboard.view')->pluck('id'));
        $viewer = $this->admin('viewer');
        $order = $this->paidOrder([], now()->subHour());

        $this->actingAs($viewer, 'admin')->get('/admin')->assertOk()->assertDontSee('id="ordersTable"', false)->assertDontSee('id="exportCsv"', false);
        $this->getJson('/admin/dashboard/data')->assertOk();
        $this->getJson('/admin/dashboard/orders')->assertForbidden();
        $this->get('/admin/dashboard/export')->assertForbidden();
        $this->postJson('/admin/dashboard/bulk-assign', ['orders' => [$order->number], 'linguist_id' => $this->linguist()->id])->assertForbidden();

        $role->permissions()->sync([]);
        $this->actingAs($viewer->fresh(), 'admin')->getJson('/admin/dashboard/data')->assertForbidden();
    }

    public function test_the_mini_stats_count_customers_linguists_and_tickets(): void
    {
        User::factory()->count(2)->create();
        $this->linguist();
        Linguist::factory()->status(LinguistStatus::Suspended)->create();

        $initial = $this->actingAs($this->admin(), 'admin')->get('/admin?range=7d')->assertOk()->viewData('initial');

        $this->assertSame('7d', $initial['range']['key']);
        $this->assertSame('2', $initial['mini']['customers']);
        $this->assertSame('1', $initial['mini']['linguists']);
        $this->assertSame('—', $initial['mini']['rating']);
        $this->assertSame('—', $initial['kpi']['ontime']['v']);
    }

    // ---------------------------------------------------------------- helpers

    private function paidOrder(array $attributes, \DateTimeInterface $paidAt, array $state = []): Order
    {
        $order = Order::factory()->create([
            'quantity' => 1,
            'source_language_id' => $this->spanish->id,
            'target_language_id' => $this->english->id,
            ...$attributes,
        ]);
        $order->forceFill([
            'status' => OrderStatus::Received,
            'payment_status' => OrderPaymentStatus::Paid,
            'paid_cents' => $order->total_cents,
            'paid_at' => $paidAt,
            'placed_at' => $paidAt,
            'due_at' => now()->addDay(),
            ...$state,
        ])->save();

        return $order;
    }

    private function linguist(): Linguist
    {
        $linguist = Linguist::factory()->status(LinguistStatus::Approved)->create();
        $linguist->forceFill(['page_rate_micros' => 120_000, 'word_rate_micros' => 400, 'weekly_capacity_pages' => 30, 'is_available' => true])->save();
        $linguist->languagePairs()->create(['source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id]);

        return $linguist;
    }
}
