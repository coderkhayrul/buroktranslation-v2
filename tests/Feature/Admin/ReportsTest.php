<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\AssignmentStatus;
use App\Enums\LinguistStatus;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PayoutStatus;
use App\Enums\RefundStatus;
use App\Enums\ServiceType;
use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\Language;
use App\Models\Linguist;
use App\Models\LinguistPayout;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Refund;
use App\Models\Role;
use Illuminate\Support\Str;

class ReportsTest extends AdminTestCase
{
    private Language $spanish;

    private Language $english;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 17)->setTime(12, 0));
        $this->spanish = Language::query()->create(['name_en' => 'Spanish', 'name_native' => 'Español', 'code' => 'es', 'is_active' => true]);
        $this->english = Language::query()->create(['name_en' => 'English', 'name_native' => 'English', 'code' => 'en', 'is_active' => true]);
    }

    public function test_the_financial_report_totals_gross_refunds_and_net_by_day(): void
    {
        $a = $this->paidOrder(['total_cents' => 6600, 'subtotal_cents' => 7000, 'discount_cents' => 400], now()->setDate(2026, 12, 10));
        $this->paidOrder(['total_cents' => 2200], now()->setDate(2026, 12, 12));
        $this->paidOrder(['total_cents' => 9900], now()->setDate(2026, 10, 1)); // outside the range
        $this->refund($a, 1000, now()->setDate(2026, 12, 12));

        $response = $this->actingAs($this->admin(), 'admin')->get('/admin/reports/financial?from=2026-12-01&to=2026-12-17')->assertOk();

        $report = $response->viewData('report');
        $this->assertSame('day', $report['granularity']);
        $this->assertCount(17, $report['rows']);
        $this->assertSame(['period' => 'Total', 'orders' => 2, 'gross' => 8800, 'discounts' => 400, 'refunds' => 1000, 'net' => 7800], $report['totals']);
        $this->assertSame(4400, $report['cards'][3]['value']); // average order
        $response->assertSee('$88.00')->assertSee('$78.00')->assertSee('Financial revenue')->assertSee('Order volume');

        $this->get('/admin/reports')->assertRedirect(route('admin.reports.show', 'financial'));
    }

    public function test_reports_export_as_csv_and_pdf_and_are_logged(): void
    {
        $this->paidOrder(['total_cents' => 2200], now()->setDate(2026, 12, 10));
        $this->actingAs($this->admin(), 'admin');

        $csv = $this->get('/admin/reports/financial/export/csv?from=2026-12-01&to=2026-12-17')->assertOk();
        $this->assertStringContainsString('attachment; filename=burok-financial-20261201-20261217.csv', (string) $csv->headers->get('Content-Disposition'));
        $content = $csv->streamedContent();
        $this->assertStringContainsString('Period,"Paid orders",Gross,Discounts,Refunds,Net', $content);
        $this->assertStringContainsString('"Thu, Dec 10, 2026",1,22.00,0.00,0.00,22.00', $content);
        $this->assertStringContainsString('Total,1,22.00,0.00,0.00,22.00', $content);

        $pdf = $this->get('/admin/reports/volume/export/pdf?from=2026-12-01&to=2026-12-17')->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', (string) $pdf->getContent());

        $this->get('/admin/reports/volume/export/xlsx')->assertNotFound();
        $this->assertSame(2, ActivityLog::query()->where('event', 'report.exported')->count());
    }

    public function test_the_volume_and_turnaround_reports_count_orders_and_deadlines(): void
    {
        $late = $this->paidOrder(['quantity' => 2], now()->setDate(2026, 12, 5)->setTime(9, 0));
        $late->forceFill(['status' => OrderStatus::Delivered, 'due_at' => now()->setDate(2026, 12, 6), 'delivered_at' => now()->setDate(2026, 12, 7)->setTime(9, 0)])->save();
        $onTime = $this->paidOrder(['service_type' => ServiceType::Standard, 'quantity' => 900], now()->setDate(2026, 12, 6)->setTime(9, 0));
        $onTime->forceFill(['status' => OrderStatus::Delivered, 'due_at' => now()->setDate(2026, 12, 8), 'delivered_at' => now()->setDate(2026, 12, 7)->setTime(9, 0)])->save();
        $cancelled = Order::factory()->create(['created_at' => now()->setDate(2026, 12, 7)]);
        $cancelled->forceFill(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()->setDate(2026, 12, 8)])->save();

        $this->actingAs($this->admin(), 'admin');

        $volume = $this->get('/admin/reports/volume?from=2026-12-01&to=2026-12-17')->assertOk()->viewData('report');
        $this->assertSame(3, $volume['totals']['created']);
        $this->assertSame(2, $volume['totals']['paid']);
        $this->assertSame(2, $volume['totals']['delivered']);
        $this->assertSame(1, $volume['totals']['cancelled']);
        $this->assertSame(2, $volume['totals']['pages']);
        $this->assertSame(900, $volume['totals']['words']);
        $this->assertSame(66.7, $volume['cards'][2]['value']);

        $turnaround = $this->get('/admin/reports/turnaround?from=2026-12-01&to=2026-12-17')->assertOk()->viewData('report');
        $this->assertSame(2, $turnaround['totals']['delivered']);
        $this->assertSame(1, $turnaround['totals']['late']);
        $this->assertSame(50.0, $turnaround['totals']['on_time_rate']);
        $this->assertSame(36.0, $turnaround['totals']['avg_hours']); // 48 h and 24 h

        $year = $this->get('/admin/reports/volume?from=2026-01-01&to=2026-12-17')->assertOk()->viewData('report');
        $this->assertSame('month', $year['granularity']);
        $this->assertCount(12, $year['rows']);
    }

    public function test_the_payouts_report_shows_earned_paid_and_unpaid_per_linguist(): void
    {
        $linguist = Linguist::factory()->status(LinguistStatus::Approved)->create(['first_name' => 'Elena', 'last_name' => 'Marquez']);
        $paid = $this->payout($linguist, 3000, now()->setDate(2026, 12, 9));
        $this->assignment($linguist, 3000, now()->setDate(2026, 12, 8), $paid);
        $this->assignment($linguist, 1500, now()->setDate(2026, 12, 11));
        $this->assignment($linguist, 9900, now()->setDate(2026, 9, 1)); // outside the range

        $report = $this->actingAs($this->admin(), 'admin')->get('/admin/reports/payouts?from=2026-12-01&to=2026-12-17')->assertOk()->assertSee('Elena Marquez')->viewData('report');

        $this->assertSame([['linguist' => 'Elena Marquez', 'jobs' => 2, 'earned' => 4500, 'payouts' => 1, 'paid' => 3000, 'unpaid' => 1500]], $report['rows']);
        $this->assertSame(1, $report['cards'][3]['value']);
    }

    public function test_date_ranges_are_validated(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->get('/admin/reports/financial?from=2026-12-10&to=2026-12-01')->assertRedirect(route('admin.reports.show', 'financial'))->assertSessionHasErrors('to');
        $this->get('/admin/reports/financial?from=2024-01-01&to=2026-12-01')->assertSessionHasErrors('to');
        $this->get('/admin/reports/financial?from=yesterday')->assertSessionHasErrors('from');
        $this->get('/admin/reports/nope')->assertNotFound();

        $default = $this->get('/admin/reports/financial')->assertOk();
        $this->assertSame(['from' => '2026-11-18', 'to' => '2026-12-17'], $default->viewData('range'));
    }

    public function test_each_report_needs_the_permission_of_its_data(): void
    {
        $role = Role::query()->create(['name' => 'Ops', 'slug' => 'ops']);
        $role->permissions()->sync(Permission::query()->whereIn('slug', ['dashboard.view', 'orders.view'])->pluck('id'));
        $this->actingAs($this->admin('ops'), 'admin');

        $this->get('/admin/reports')->assertRedirect(route('admin.reports.show', 'volume'));
        $this->get('/admin/reports/volume')->assertOk()->assertSee('Turnaround performance')->assertDontSee('Linguist payouts');
        $this->get('/admin/reports/financial')->assertForbidden();
        $this->get('/admin/reports/payouts/export/csv')->assertForbidden();

        $role->permissions()->sync(Permission::query()->where('slug', 'dashboard.view')->pluck('id'));
        $this->actingAs($this->admin('ops'), 'admin')->get('/admin/reports')->assertForbidden();
    }

    // ---------------------------------------------------------------- helpers

    private function paidOrder(array $attributes, \DateTimeInterface $paidAt): Order
    {
        $order = Order::factory()->create(['quantity' => 1, 'source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id, 'created_at' => $paidAt, ...$attributes]);
        $order->forceFill(['status' => OrderStatus::Received, 'payment_status' => OrderPaymentStatus::Paid, 'paid_cents' => $order->total_cents, 'paid_at' => $paidAt, 'placed_at' => $paidAt, 'due_at' => now()->addDay()])->save();

        return $order;
    }

    private function refund(Order $order, int $cents, \DateTimeInterface $at): Refund
    {
        $payment = Payment::query()->forceCreate([
            'uuid' => (string) Str::uuid(), 'order_id' => $order->id, 'gateway' => 'bank_transfer', 'mode' => 'live', 'status' => 'succeeded',
            'amount_cents' => $order->total_cents, 'currency' => 'USD', 'idempotency_key' => (string) Str::uuid(), 'paid_at' => $order->paid_at,
        ]);

        return Refund::query()->forceCreate([
            'uuid' => (string) Str::uuid(), 'payment_id' => $payment->id, 'order_id' => $order->id, 'amount_cents' => $cents, 'currency' => 'USD',
            'status' => RefundStatus::Succeeded, 'reason' => 'Late delivery', 'processed_at' => $at,
        ]);
    }

    private function payout(Linguist $linguist, int $cents, \DateTimeInterface $paidAt): LinguistPayout
    {
        return LinguistPayout::query()->forceCreate([
            'reference' => 'PO-'.random_int(10000, 99999), 'linguist_id' => $linguist->id, 'amount_cents' => $cents, 'currency' => 'USD',
            'status' => PayoutStatus::Paid, 'paid_at' => $paidAt,
        ]);
    }

    private function assignment(Linguist $linguist, int $cents, \DateTimeInterface $completedAt, ?LinguistPayout $payout = null): Assignment
    {
        $order = $this->paidOrder([], $completedAt);

        return Assignment::query()->forceCreate([
            'order_id' => $order->id, 'linguist_id' => $linguist->id, 'source_language_id' => $this->spanish->id, 'target_language_id' => $this->english->id,
            'status' => AssignmentStatus::Completed, 'unit' => 'page', 'units' => 1, 'rate_micros' => $cents * 100, 'payout_cents' => $cents,
            'due_at' => $completedAt, 'completed_at' => $completedAt, 'payout_id' => $payout?->id,
        ]);
    }
}
