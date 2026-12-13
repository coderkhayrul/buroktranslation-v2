<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('linguist_id')->constrained()->restrictOnDelete();
            $table->foreignId('source_language_id')->constrained('languages')->restrictOnDelete();
            $table->foreignId('target_language_id')->constrained('languages')->restrictOnDelete();
            $table->string('status', 20)->default('offered');
            $table->string('unit', 10); // page | word
            $table->unsignedInteger('units');
            $table->unsignedBigInteger('rate_micros');
            $table->unsignedBigInteger('payout_cents');
            $table->timestamp('due_at');
            $table->text('instructions')->nullable();
            $table->string('decline_reason', 500)->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('payout_id')->nullable()->constrained('linguist_payouts')->nullOnDelete();
            $table->timestamps();

            $table->index(['linguist_id', 'status']);
            $table->index(['status', 'due_at']);
            $table->index(['linguist_id', 'completed_at']);
        });

        Schema::create('assignment_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_revision')->default(false);
            $table->boolean('from_customer')->default(false); // a customer's request, passed on by an admin
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_notes');
        Schema::dropIfExists('assignments');
    }
};
