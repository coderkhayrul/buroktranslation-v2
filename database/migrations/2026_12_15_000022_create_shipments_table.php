<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Printed (and notarized / apostilled) copies sent by post or courier. One per order. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('method', 20);
            $table->unsignedBigInteger('fee_cents')->default(0);
            $table->string('recipient_name', 150);
            $table->string('address_line', 255);
            $table->string('city', 120);
            $table->string('postal_code', 20);
            $table->string('country', 80);
            $table->string('status', 20)->default('pending');
            $table->string('courier', 60)->nullable();
            $table->string('tracking_number', 80)->nullable();
            $table->string('tracking_url', 255)->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
