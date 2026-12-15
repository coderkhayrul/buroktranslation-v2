<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Custom quotes created by admins. The customer opens a private link (token stored as a SHA-256 hash),
 * accepts and pays; accepting creates the order. Money is in integer cents.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotes', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('customer_name', 150);
            $table->string('customer_email', 190)->index();
            $table->string('customer_phone', 30)->nullable();
            $table->string('service_type', 20);
            $table->foreignId('source_language_id')->nullable()->constrained('languages')->restrictOnDelete();
            $table->foreignId('target_language_id')->nullable()->constrained('languages')->restrictOnDelete();
            $table->unsignedInteger('quantity');                 // pages or words, as the service counts
            $table->boolean('rush')->default(false);
            $table->boolean('notarization')->default(false);
            $table->boolean('apostille')->default(false);
            $table->string('shipping_method', 20)->nullable();   // set when a printed copy is included
            $table->text('request')->nullable();                 // what the customer asked for
            $table->text('message')->nullable();                 // shown to the customer with the price
            $table->json('lines');                               // [{label, amount_cents}]
            $table->unsignedBigInteger('total_cents');
            $table->char('currency', 3)->default('USD');
            $table->unsignedSmallInteger('turnaround_hours');
            $table->date('valid_until');
            $table->string('status', 20)->default('draft');
            $table->char('token_hash', 64)->nullable()->unique();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('quote_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('name', 150);
            $table->string('mime', 120);
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_files');
        Schema::dropIfExists('quotes');
    }
};
