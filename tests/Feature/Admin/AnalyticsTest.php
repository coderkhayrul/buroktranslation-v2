<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\AdminPermission;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Enums\ServiceType;
use App\Models\Language;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Quote;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

/** Sidebar → Analytics: KPIs, trend, breakdowns, date filters and CSV export. */
class AnalyticsTest extends AdminTestCase
{
    private Language $spanish;

    private Language $english;

    private Language $french;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->travelTo(now()->setDate(2026, 12, 17)->setTime(12, 0));
        $this->spanish = Language::query()->create(['name_en' => 'Spanish', 'name_native' => 'Español', 'code' => 'es', 'is_active' => true]);
        $this->english = Language::query()->create(['name_en' => 'English', 'name_native' => 'English', 'code' => 'en', 'is_active' => true]);
        $this->french = Language::query()->create(['name_en' => 'French', 'name_native' => 'Français', 'code' => 'fr', 'is_active' => true]);
    }

    public function test_the_page_shows_kpis_trend_and_breakdowns_for_the_default_30_days(): void
    {
        $this->seedActivity();

        $response = $this->actingAs($this->admin(), 'admin')->get(route('admin.analytics.index'))->assertOk();

        $kpis = $response->viewData('kpis');
        $this->assertSame('$150', $kpis['revenue']['value']);               // 66 + 22 + 44 + 22, less a $4 refund
        $this->assertSame('4', $kpis['orders']['value']);
        $this->assertEquals(300.0, $kpis['orders']['delta']);                 // 4 vs 1 in the 30 days before
        $this->assertSame('$37.50', $kpis['aov']['value']);
        $this->assertSame('50.0%', $kpis['conversion']['value']);             // 1 of 2 quotes sent was accepted
        $this->assertSame('50.0%', $kpis['ontime']['value']);                 // 1 of 2 delivered by the deadline
        $this->assertCount(30, $response->viewData('series'));
        $this->assertSame(15000, array_sum(array_column($response->viewData('series'), 'revenue_cents')));

        $services = collect($response->viewData('services'))->keyBy('label');
        $this->assertSame(12800, $services['Certified translation']['revenue_cents']);
        $this->assertSame(3, $services['Certified translation']['orders']);
        $this->assertSame(600, $services['Standard translation']['quantity']);

        $this->assertSame([
            ['label' => 'Spanish to English', 'orders' => 3, 'revenue_cents' => 12800],
            ['label' => 'French to English', 'orders' => 1, 'revenue_cents' => 2200],
        ], $response->viewData('pairs'));

        $response->assertSee('Analytics')
            ->assertSee('Last 30 days compared with the period before.')
            ->assertSee('Spanish to English')
            ->assertSee('Quote to order')
            ->assertSee('href="'.e(route('admin.analytics.export', ['range' => '30d', 'dataset' => 'trend'])).'"', false)
            ->assertSee('<a href="'.route('admin.analytics.index', ['range' => '30d']).'" class="seg-btn active" aria-current="page">30 days</a>', false);
    }

    public function test_date_range_filters(): void
    {
        $this->seedActivity();
        $this->actingAs($this->admin(), 'admin');

        $week = $this->get(route('admin.analytics.index', ['range' => '7d']))->assertOk();
        $this->assertSame('3', $week->viewData('kpis')['orders']['value']);   // the order 10 days ago is outside
        $this->assertCount(7, $week->viewData('series'));

        $today = $this->get(route('admin.analytics.index', ['range' => 'today']))->assertOk();
        $this->assertSame('1', $today->viewData('kpis')['orders']['value']);
        $this->assertCount(24, $today->viewData('series'));

        $quarter = $this->get(route('admin.analytics.index', ['range' => '90d']))->assertOk();
        $this->assertSame('5', $quarter->viewData('kpis')['orders']['value']); // includes the order 40 days ago
        $this->assertCount(13, $quarter->viewData('series'));                   // weekly
        $this->assertSame(5, array_sum(array_column($quarter->viewData('series'), 'orders')));

        $year = $this->get(route('admin.analytics.index', ['range' => '12m']))->assertOk();
        $this->assertCount(12, $year->viewData('series'));

        $this->get(route('admin.analytics.index', ['range' => 'forever']))->assertRedirect()->assertSessionHasErrors('range');
    }

    public function test_csv_export_for_each_dataset(): void
    {
        $this->seedActivity();
        $this->actingAs($this->admin(), 'admin');

        $trend = $this->get(route('admin.analytics.export', ['range' => '7d', 'dataset' => 'trend']))->assertOk();
        $this->assertStringContainsString('text/csv', (string) $trend->headers->get('Content-Type'));
        $this->assertStringContainsString('burok-analytics-trend-7d-2026-12-17.csv', (string) $trend->headers->get('Content-Disposition'));
        $csv = $trend->streamedContent();
        $this->assertStringContainsString('Period,Orders,"Revenue (USD)"', $csv);
        $this->assertSame(1 + 7, count(array_filter(explode("\n", trim($csv)))));

        $pairs = $this->get(route('admin.analytics.export', ['dataset' => 'pairs']))->assertOk()->streamedContent();
        $this->assertStringContainsString('"Spanish to English",3,128.00', $pairs);

        $summary = $this->get(route('admin.analytics.export', ['dataset' => 'summary']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Revenue,$150,', $summary);
        $this->assertStringContainsString('"Quote to order",50.0%', $summary);

        $services = $this->get(route('admin.analytics.export', ['dataset' => 'services']))->assertOk()->streamedContent();
        $this->assertStringContainsString('"Standard translation",1,600,words,22.00', $services);

        $this->get(route('admin.analytics.export', ['dataset' => 'customers']))->assertRedirect()->assertSessionHasErrors('dataset');
    }

    public function test_an_empty_period_renders_without_figures(): void
    {
        $response = $this->actingAs($this->admin(), 'admin')->get(route('admin.analytics.index', ['range' => 'today']))->assertOk();

        $this->assertSame('$0', $response->viewData('kpis')['revenue']['value']);
        $this->assertSame('—', $response->viewData('kpis')['aov']['value']);
        $this->assertNull($response->viewData('kpis')['orders']['delta']);
        $response->assertSee('No paid orders in this period.');
    }

    public function test_guests_customers_and_admins_without_dashboard_access_are_blocked(): void
    {
        $this->get(route('admin.analytics.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.analytics.export'))->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create(), 'web');
        $this->get(route('admin.analytics.index'))->assertRedirect(route('admin.login'));

        $role = Role::query()->create(['name' => 'Orders only', 'slug' => 'orders-only', 'description' => 'Test role']);
        $role->permissions()->sync(Permission::query()->where('slug', AdminPermission::OrdersView->value)->pluck('id'));
        $ordersOnly = $this->admin('orders-only', ['role_id' => $role->id]);

        $this->actingAs($ordersOnly, 'admin');
        $this->get(route('admin.analytics.index'))->assertForbidden();
        $this->get(route('admin.analytics.export', ['dataset' => 'summary']))->assertForbidden();
        $this->get(route('admin.orders.index'))->assertOk()->assertDontSee('href="'.route('admin.analytics.index').'"', false);

        // Support/Reviewer has dashboard.view, so the page and the sidebar link are there.
        $this->actingAs($this->admin(Role::SUPPORT_REVIEWER), 'admin');
        $this->get(route('admin.analytics.index'))->assertOk()->assertSee('href="'.route('admin.analytics.index').'"', false);
    }

    /** 4 paid orders in the last 30 days (one 10 days ago), 1 in the 30 days before; 2 delivered; 2 quotes sent, 1 accepted. */
    private function seedActivity(): void
    {
        $this->paidOrder(['total_cents' => 6600, 'quantity' => 3], now()->subHour());
        $this->paidOrder(['total_cents' => 2200, 'source_language_id' => $this->french->id], now()->subDays(10));
        $this->paidOrder(['total_cents' => 9900], now()->subDays(40));
        $late = $this->paidOrder(['total_cents' => 4400, 'quantity' => 2], now()->subDays(5));
        $late->forceFill(['status' => OrderStatus::Delivered, 'due_at' => now()->subDays(4), 'delivered_at' => now()->subDays(3), 'refunded_cents' => 400])->save();
        $onTime = $this->paidOrder(['total_cents' => 2200, 'service_type' => ServiceType::Standard, 'quantity' => 600], now()->subDays(5));
        $onTime->forceFill(['status' => OrderStatus::Delivered, 'due_at' => now()->subDays(1), 'delivered_at' => now()->subDays(2)])->save();

        $this->quote(QuoteStatus::Accepted, now()->subDays(6));
        $this->quote(QuoteStatus::Sent, now()->subDays(3));
        $this->quote(QuoteStatus::Draft, null);
    }

    private function paidOrder(array $attributes, \DateTimeInterface $paidAt): Order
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
        ])->save();

        return $order;
    }

    private function quote(QuoteStatus $status, ?\DateTimeInterface $sentAt): Quote
    {
        static $n = 0;

        return Quote::query()->forceCreate([
            'reference' => 'Q-TEST-'.++$n,
            'customer_name' => 'Quote Customer',
            'customer_email' => 'quote@example.com',
            'service_type' => ServiceType::Certified,
            'quantity' => 2,
            'lines' => [['label' => 'Translation', 'amount_cents' => 4400]],
            'total_cents' => 4400,
            'turnaround_hours' => 48,
            'valid_until' => now()->addDays(14)->toDateString(),
            'status' => $status,
            'sent_at' => $sentAt,
            'accepted_at' => $status === QuoteStatus::Accepted ? $sentAt : null,
        ]);
    }
}
