<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Minimal orders: who ordered and what it costs. The Orders phase adds the workflow
 * (languages, files, linguists, delivery). Money is in integer cents.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 150);
            $table->string('customer_email', 190)->index();
            $table->string('service_type', 20);
            $table->unsignedInteger('quantity');
            $table->json('details')->nullable();          // priced lines and options at order time
            $table->foreignId('promo_code_id')->nullable()->constrained()->nullOnDelete();
            $table->string('promo_code', 40)->nullable();
            $table->unsignedBigInteger('subtotal_cents');
            $table->unsignedBigInteger('discount_cents')->default(0);
            $table->unsignedBigInteger('total_cents');
            $table->char('currency', 3)->default('USD');
            $table->string('payment_status', 20)->default('unpaid')->index();
            $table->unsignedBigInteger('paid_cents')->default(0);
            $table->unsignedBigInteger('refunded_cents')->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->unsignedBigInteger('invoice_id')->nullable(); // foreign key added with the invoices table
            $table->timestamps();

            $table->index('created_at');
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
