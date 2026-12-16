<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\GatewayMode;
use App\Enums\InvoiceType;
use App\Enums\OrderPaymentStatus;
use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Jobs\GenerateMonthlyInvoices;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\Role;
use App\Models\User;
use App\Services\Invoices\InvoiceService;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Payments\PaymentService;
use App\Services\Settings\SettingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

class FinanceTest extends AdminTestCase
{
    // ---------------------------------------------------------------- Payment gateway settings

    public function test_gateway_settings_save_encrypted_keys_per_mode(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->get('/admin/settings/payments')->assertOk()->assertSee(route('webhooks.payments', 'stripe'));

        $this->put('/admin/settings/payments', $this->gatewayForm([
            'stripe_enabled' => '1',
            'stripe_sandbox_publishable_key' => 'pk_test_abc',
            'stripe_sandbox_secret_key' => 'sk_test_SECRETVALUE',
            'stripe_sandbox_webhook_secret' => 'whsec_abc',
        ]))->assertRedirect('/admin/settings/payments')->assertSessionHasNoErrors();

        $raw = (string) DB::table('settings')->where('key', 'stripe_sandbox_secret_key')->value('encrypted_value');
        $this->assertNotSame('', $raw);
        $this->assertStringNotContainsString('SECRETVALUE', $raw);
        $this->assertSame([PaymentGateway::Stripe], app(PaymentGatewayManager::class)->available());
        $this->get('/admin/settings/payments')->assertOk()->assertDontSee('sk_test_SECRETVALUE');

        // Switching to live with no live keys is refused; the sandbox keys are kept.
        $this->put('/admin/settings/payments', $this->gatewayForm(['stripe_enabled' => '1', 'stripe_mode' => 'live']))
            ->assertSessionHasErrors(['stripe_live_secret_key', 'stripe_live_webhook_secret']);
        $this->assertSame(GatewayMode::Sandbox, app(PaymentGatewayManager::class)->config(PaymentGateway::Stripe)->mode);
    }

    public function test_gateway_settings_reject_keys_for_the_wrong_mode_and_incomplete_gateways(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->put('/admin/settings/payments', $this->gatewayForm(['stripe_sandbox_secret_key' => 'sk_live_abc', 'stripe_live_publishable_key' => 'pk_test_abc']))
            ->assertSessionHasErrors(['stripe_sandbox_secret_key', 'stripe_live_publishable_key']);

        $this->put('/admin/settings/payments', $this->gatewayForm(['paypal_enabled' => '1', 'bank_enabled' => '1']))
            ->assertSessionHasErrors(['paypal_sandbox_client_id', 'paypal_sandbox_client_secret', 'paypal_sandbox_webhook_id', 'bank_account_name', 'bank_name', 'bank_account_number']);

        $this->put('/admin/settings/payments', $this->gatewayForm(['bank_enabled' => '1', 'bank_account_name' => 'Burok LLC', 'bank_name' => 'First Bank', 'bank_account_number' => '0001 2345', 'bank_swift' => 'BAD']))
            ->assertSessionHasErrors(['bank_swift']);

        $this->assertSame([], app(PaymentGatewayManager::class)->available());
    }

    public function test_only_settings_managers_can_change_gateways(): void
    {
        $this->actingAs($this->admin(Role::SUPPORT_REVIEWER), 'admin');

        $this->get('/admin/settings/payments')->assertForbidden();
        $this->put('/admin/settings/payments', $this->gatewayForm(['bank_enabled' => '1']))->assertForbidden();
    }

    // ---------------------------------------------------------------- Promo codes

    public function test_promo_code_crud(): void
    {
        $this->actingAs($this->admin(Role::MANAGER), 'admin');

        $this->post('/admin/promo-codes', ['code' => ' spring25 ', 'discount_type' => 'percent', 'discount_value' => '25', 'max_discount' => '50', 'expires_at' => now()->addMonth()->format('Y-m-d\TH:i'), 'max_redemptions' => '100', 'is_active' => '1'])
            ->assertRedirect('/admin/promo-codes')->assertSessionHasNoErrors();
        $promo = PromoCode::query()->where('code', 'SPRING25')->sole();
        $this->assertSame('active', $promo->state());

        $this->get('/admin/promo-codes?status=active&q=spring')->assertOk()->assertSee('SPRING25');
        $this->get('/admin/promo-codes?status=inactive')->assertOk()->assertDontSee('SPRING25');
        $this->get("/admin/promo-codes/{$promo->id}/edit")->assertOk();

        // A fixed discount drops the percentage cap.
        $this->put("/admin/promo-codes/{$promo->id}", ['code' => 'SPRING25', 'discount_type' => 'fixed', 'discount_value' => '10.5', 'max_discount' => '50', 'is_active' => '0'])
            ->assertRedirect('/admin/promo-codes');
        $promo->refresh();
        $this->assertSame('10.50', (string) $promo->discount_value);
        $this->assertNull($promo->max_discount);
        $this->assertSame('inactive', $promo->state());

        $this->delete("/admin/promo-codes/{$promo->id}")->assertRedirect();
        $this->assertModelMissing($promo);

        foreach (['promo_code.created', 'promo_code.updated', 'promo_code.deleted'] as $event) {
            $this->assertDatabaseHas('activity_logs', ['event' => $event]);
        }
    }

    public function test_promo_code_validation_and_used_codes_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin(Role::MANAGER), 'admin');
        $used = PromoCode::query()->create(['code' => 'USED', 'discount_type' => 'fixed', 'discount_value' => '5.00', 'is_active' => true]);
        $used->forceFill(['redemptions_count' => 3])->save();

        $this->post('/admin/promo-codes', ['code' => 'used', 'discount_type' => 'percent', 'discount_value' => '120', 'starts_at' => '2027-02-01T00:00', 'expires_at' => '2027-01-01T00:00'])
            ->assertSessionHasErrors(['code', 'discount_value', 'expires_at']);
        $this->post('/admin/promo-codes', ['code' => 'BAD CODE!', 'discount_type' => 'fixed', 'discount_value' => '5'])->assertSessionHasErrors(['code']);
        $this->put("/admin/promo-codes/{$used->id}", ['code' => 'USED', 'discount_type' => 'fixed', 'discount_value' => '5', 'max_redemptions' => '2'])->assertSessionHasErrors(['max_redemptions']);

        $this->delete("/admin/promo-codes/{$used->id}")->assertForbidden();
        $this->assertModelExists($used);
    }

    public function test_support_reviewers_cannot_manage_promo_codes(): void
    {
        $this->actingAs($this->admin(Role::SUPPORT_REVIEWER), 'admin');

        $this->get('/admin/promo-codes')->assertForbidden();
        $this->post('/admin/promo-codes', ['code' => 'X1X', 'discount_type' => 'fixed', 'discount_value' => '5'])->assertForbidden();
    }

    // ---------------------------------------------------------------- Payments

    public function test_payments_list_details_and_bank_transfer_verification(): void
    {
        $payment = $this->bankPayment(4400);
        $this->actingAs($this->admin(Role::MANAGER), 'admin');

        $this->get('/admin/payments')->assertOk()->assertSee($payment->order->number);
        $this->get('/admin/payments?status=awaiting_transfer&gateway=bank_transfer')->assertOk()->assertSee($payment->order->number);
        $this->get('/admin/payments?status=succeeded')->assertOk()->assertDontSee($payment->order->number);
        $this->get('/admin/payments?q='.$payment->order->customer_email)->assertOk()->assertSee($payment->order->number);
        $this->get("/admin/payments/{$payment->uuid}")->assertOk()->assertSee('Verify transfer');

        $this->post("/admin/payments/{$payment->uuid}/verify", ['amount_received' => '43.00', 'bank_reference' => 'STMT-1'])
            ->assertSessionHasErrors('amount_received');
        $this->assertSame(PaymentStatus::AwaitingTransfer, $payment->fresh()->status);

        $this->post("/admin/payments/{$payment->uuid}/verify", ['amount_received' => '44', 'bank_reference' => 'STMT-1', 'note' => 'OK'])
            ->assertRedirect("/admin/payments/{$payment->uuid}");
        $this->assertSame(PaymentStatus::Succeeded, $payment->fresh()->status);
        $this->assertSame(OrderPaymentStatus::Paid, $payment->order->fresh()->payment_status);

        // Verified once: the form is gone and a second post is refused.
        $this->get("/admin/payments/{$payment->uuid}")->assertOk()->assertDontSee('Verify transfer')->assertSee('Refund');
        $this->post("/admin/payments/{$payment->uuid}/verify", ['amount_received' => '44', 'bank_reference' => 'STMT-2'])->assertForbidden();
    }

    public function test_support_reviewers_see_payments_but_cannot_verify_or_refund(): void
    {
        $payment = $this->bankPayment(4400);
        $this->actingAs($this->admin(Role::SUPPORT_REVIEWER), 'admin');

        $this->get('/admin/payments')->assertOk();
        $this->get("/admin/payments/{$payment->uuid}")->assertOk()->assertDontSee('Verify transfer');
        $this->post("/admin/payments/{$payment->uuid}/verify", ['amount_received' => '44', 'bank_reference' => 'X'])->assertForbidden();
        $this->post("/admin/payments/{$payment->uuid}/refund", ['amount' => '1', 'reason' => 'x'])->assertForbidden();
        $this->assertSame(PaymentStatus::AwaitingTransfer, $payment->fresh()->status);
    }

    public function test_admin_refunds_a_bank_payment_from_the_payment_page(): void
    {
        $payment = $this->paidBankPayment(5000);
        $this->actingAs($this->admin(Role::MANAGER), 'admin');

        $this->post("/admin/payments/{$payment->uuid}/refund", ['amount' => '20', 'reason' => 'Two pages not needed'])->assertSessionHasErrors('transfer_reference');
        $this->post("/admin/payments/{$payment->uuid}/refund", ['amount' => '60', 'reason' => 'Too much', 'transfer_reference' => 'OUT-1'])->assertSessionHasErrors('amount');
        $this->assertSame(0, $payment->refunds()->count());

        $this->post("/admin/payments/{$payment->uuid}/refund", ['amount' => '20', 'reason' => 'Two pages not needed', 'transfer_reference' => 'OUT-1'])
            ->assertRedirect("/admin/payments/{$payment->uuid}");
        $this->assertSame(OrderPaymentStatus::PartiallyRefunded, $payment->order->fresh()->payment_status);
        $this->assertSame(2000, $payment->fresh()->refunded_cents);
    }

    // ---------------------------------------------------------------- Refunds

    public function test_refund_queue_approve_and_reject(): void
    {
        $payment = $this->paidBankPayment(5000);
        $customer = User::factory()->create();
        $service = app(PaymentService::class);
        $first = $service->requestRefund($payment, 5000, 'Translation was late', $customer);
        $this->actingAs($this->admin(Role::MANAGER), 'admin');

        $this->get('/admin/refunds?status=requested')->assertOk()->assertSee($payment->order->number)->assertSee('Translation was late');
        $this->get("/admin/refunds/{$first->uuid}")->assertOk()->assertSee('Approve and refund');
        $this->get('/admin/payments')->assertSee('sb-badge warn', false);

        $this->post("/admin/refunds/{$first->uuid}/approve", ['amount' => '30'])->assertSessionHasErrors('transfer_reference');
        $this->post("/admin/refunds/{$first->uuid}/approve", ['amount' => '30', 'transfer_reference' => 'OUT-9', 'note' => 'Partial'])
            ->assertRedirect("/admin/refunds/{$first->uuid}");
        $first->refresh();
        $this->assertSame(RefundStatus::Succeeded, $first->status);
        $this->assertSame(3000, $first->amount_cents);

        $second = $service->requestRefund($payment->fresh(), 2000, 'And the rest', $customer);
        $this->post("/admin/refunds/{$second->uuid}/reject", [])->assertSessionHasErrors('note');
        $this->post("/admin/refunds/{$second->uuid}/reject", ['note' => 'Not eligible'])->assertRedirect();
        $this->assertSame(RefundStatus::Rejected, $second->fresh()->status);

        // Decided refunds cannot be decided again.
        $this->post("/admin/refunds/{$second->uuid}/approve", ['amount' => '20', 'transfer_reference' => 'X'])->assertForbidden();
    }

    public function test_support_reviewers_can_view_refunds_but_not_decide(): void
    {
        $payment = $this->paidBankPayment(5000);
        $refund = app(PaymentService::class)->requestRefund($payment, 1000, 'Typo', User::factory()->create());
        $this->actingAs($this->admin(Role::SUPPORT_REVIEWER), 'admin');

        $this->get('/admin/refunds')->assertOk();
        $this->get("/admin/refunds/{$refund->uuid}")->assertOk()->assertDontSee('Approve and refund');
        $this->post("/admin/refunds/{$refund->uuid}/approve", ['amount' => '10', 'transfer_reference' => 'X'])->assertForbidden();
        $this->post("/admin/refunds/{$refund->uuid}/reject", ['note' => 'No'])->assertForbidden();
    }

    // ---------------------------------------------------------------- Invoices

    public function test_personal_order_invoice_list_show_and_pdf(): void
    {
        $payment = $this->paidBankPayment(4400);
        $invoice = Invoice::query()->sole();
        $this->assertSame(InvoiceType::Order, $invoice->type);
        $this->actingAs($this->admin(Role::SUPPORT_REVIEWER), 'admin');

        $this->get('/admin/invoices')->assertOk()->assertSee($invoice->number);
        $this->get('/admin/invoices?type=monthly')->assertOk()->assertDontSee($invoice->number);
        $this->get("/admin/invoices/{$invoice->number}")->assertOk()->assertSee($payment->order->number)->assertSee('$44.00');

        $download = $this->get("/admin/invoices/{$invoice->number}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('attachment', (string) $download->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', (string) $download->getContent());
        $inline = $this->get("/admin/invoices/{$invoice->number}/pdf?inline=1")->assertOk();
        $this->assertStringContainsString('inline', (string) $inline->headers->get('content-disposition'));
    }

    public function test_business_accounts_get_one_monthly_invoice_of_paid_orders(): void
    {
        $business = User::factory()->business()->create(['company_name' => 'Acme Inc']);
        $lastMonth = CarbonImmutable::now()->subMonthNoOverflow();
        $paidA = $this->paidOrderFor($business, 3000, $lastMonth->startOfMonth()->addDays(2));
        $paidB = $this->paidOrderFor($business, 5000, $lastMonth->startOfMonth()->addDays(20));
        $unpaid = Order::factory()->forUser($business)->create(['created_at' => $lastMonth->startOfMonth()->addDays(5)]);
        $thisMonth = $this->paidOrderFor($business, 1000, CarbonImmutable::now()->startOfMonth()->addHour());

        $invoices = app(InvoiceService::class);
        $this->assertSame(1, $invoices->generateMonthly($lastMonth));
        $this->assertSame(0, $invoices->generateMonthly($lastMonth), 'running again bills nothing twice');

        $invoice = Invoice::query()->where('type', InvoiceType::Monthly->value)->sole();
        $this->assertSame(8000, $invoice->total_cents);
        $this->assertSame('Acme Inc', $invoice->billed_to['company']);
        $this->assertSame([$paidA->id, $paidB->id], $invoice->orders()->orderBy('id')->pluck('id')->all());
        $this->assertNull($unpaid->fresh()->invoice_id, 'abandoned checkouts are never billed');
        $this->assertNull($thisMonth->fresh()->invoice_id);
    }

    public function test_paid_business_orders_wait_for_the_monthly_invoice(): void
    {
        $business = User::factory()->business()->create();
        $order = Order::factory()->forUser($business)->create(['total_cents' => 3000]);
        $this->enableBank();
        $service = app(PaymentService::class);
        $service->verifyBankTransfer($service->start($order, PaymentGateway::BankTransfer), 3000, 'IN', null, $this->admin(Role::MANAGER));

        $this->assertSame(0, Invoice::query()->count());
    }

    public function test_generate_monthly_invoices_is_queued_for_a_finished_month(): void
    {
        config(['features.business_accounts' => true]); // switched off by default (config/features.php)
        Queue::fake();
        $this->actingAs($this->admin(Role::MANAGER), 'admin');

        $this->post('/admin/invoices/generate', ['month' => now()->format('Y-m')])->assertSessionHasErrors('month');
        $month = now()->subMonthNoOverflow()->format('Y-m');
        $this->post('/admin/invoices/generate', ['month' => $month])->assertRedirect('/admin/invoices');

        Queue::assertPushed(GenerateMonthlyInvoices::class, 1);

        $this->actingAs($this->admin(Role::SUPPORT_REVIEWER), 'admin');
        $this->post('/admin/invoices/generate', ['month' => $month])->assertForbidden();
        Queue::assertPushed(GenerateMonthlyInvoices::class, 1);
    }

    public function test_guests_and_customers_cannot_open_finance_pages(): void
    {
        $this->get('/admin/payments')->assertRedirect();
        $this->actingAs(User::factory()->create())->get('/admin/invoices')->assertRedirect();
    }

    // ---------------------------------------------------------------- helpers

    /** @param array<string, string> $overrides */
    private function gatewayForm(array $overrides = []): array
    {
        return [...['stripe_mode' => 'sandbox', 'paypal_mode' => 'sandbox', 'bank_payment_days' => '7'], ...$overrides];
    }

    private function enableBank(): void
    {
        app(SettingService::class)->update('payments', ['bank_enabled' => true, 'bank_account_name' => 'Burok Translation LLC', 'bank_name' => 'First Bank', 'bank_account_number' => '000123456789'], null);
    }

    private function bankPayment(int $cents): Payment
    {
        $this->enableBank();
        Http::preventStrayRequests();
        $order = Order::factory()->create(['subtotal_cents' => $cents, 'total_cents' => $cents]);

        return app(PaymentService::class)->start($order, PaymentGateway::BankTransfer);
    }

    private function paidBankPayment(int $cents): Payment
    {
        $payment = $this->bankPayment($cents);

        return app(PaymentService::class)->verifyBankTransfer($payment, $cents, 'IN-'.$cents, null, $this->admin(Role::MANAGER, ['email' => 'verifier'.$cents.'@example.com']));
    }

    private function paidOrderFor(User $user, int $cents, CarbonImmutable $paidAt): Order
    {
        $order = Order::factory()->forUser($user)->create(['subtotal_cents' => $cents, 'total_cents' => $cents, 'created_at' => $paidAt->subHour()]);
        $order->forceFill(['payment_status' => OrderPaymentStatus::Paid, 'paid_cents' => $cents, 'paid_at' => $paidAt])->save();

        return $order;
    }
}
