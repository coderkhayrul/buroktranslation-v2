<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('gateway', 20)->index();
            $table->string('mode', 10);
            $table->string('status', 20);
            $table->unsignedBigInteger('amount_cents');
            $table->char('currency', 3);
            $table->unsignedBigInteger('refunded_cents')->default(0);
            $table->string('idempotency_key', 100)->unique();   // one charge per key, however often it is retried
            $table->string('gateway_reference', 191)->nullable(); // Stripe Checkout Session / PayPal order / bank reference
            $table->string('gateway_payment_id', 191)->nullable()->index(); // Stripe PaymentIntent / PayPal capture
            $table->text('checkout_url')->nullable();
            $table->json('instructions')->nullable();              // bank transfer details shown to the customer
            $table->string('failure_reason', 255)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('verified_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('verification_note', 500)->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'gateway_reference']);
            $table->index(['status', 'created_at']);
            $table->index('created_at');
        });

        // Each webhook event is handled once, however often the gateway resends it.
        Schema::create('payment_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('gateway', 20);
            $table->string('event_id', 191);
            $table->string('type', 100);
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['gateway', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('payments');
    }
};
