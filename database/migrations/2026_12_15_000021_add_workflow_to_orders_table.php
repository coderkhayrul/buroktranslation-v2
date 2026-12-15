<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The order workflow: languages, options, contact preferences, pipeline status and its timestamps. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('status', 20)->default('pending_payment')->after('number');
            $table->foreignId('source_language_id')->nullable()->after('quantity')->constrained('languages')->restrictOnDelete();
            $table->foreignId('target_language_id')->nullable()->after('source_language_id')->constrained('languages')->restrictOnDelete();
            $table->string('purpose', 20)->nullable()->after('target_language_id');
            $table->boolean('rush')->default(false)->after('purpose');
            $table->boolean('notarization')->default(false)->after('rush');
            $table->boolean('apostille')->default(false)->after('notarization');
            $table->boolean('printed_copy')->default(false)->after('apostille');
            $table->string('customer_phone', 30)->nullable()->after('customer_email');
            $table->string('name_spelling', 150)->nullable()->after('printed_copy');
            $table->text('customer_notes')->nullable()->after('name_spelling');
            $table->boolean('notify_email')->default(true)->after('customer_notes');
            $table->boolean('notify_sms')->default(false)->after('notify_email');
            $table->string('payment_gateway', 20)->nullable()->after('currency');
            $table->foreignId('quote_id')->nullable()->after('promo_code')->constrained()->nullOnDelete();
            $table->timestamp('placed_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('files_checked_at')->nullable();
            $table->timestamp('translating_at')->nullable();
            $table->timestamp('review_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 500)->nullable();

            $table->index(['status', 'due_at']);
            $table->index('placed_at');
        });

        Schema::create('order_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::table('order_files', function (Blueprint $table): void {
            $table->unsignedSmallInteger('pages')->nullable()->after('size');           // what the customer counted
            $table->unsignedSmallInteger('analyzed_pages')->nullable()->after('pages'); // what the analyzer counted
            $table->unsignedInteger('words')->nullable()->after('analyzed_pages');
            $table->timestamp('released_at')->nullable()->after('words');               // delivered to the customer
        });
    }

    public function down(): void
    {
        Schema::table('order_files', function (Blueprint $table): void {
            $table->dropColumn(['pages', 'analyzed_pages', 'words', 'released_at']);
        });
        Schema::dropIfExists('order_notes');
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['status', 'due_at']);
            $table->dropIndex(['placed_at']);
            $table->dropConstrainedForeignId('source_language_id');
            $table->dropConstrainedForeignId('target_language_id');
            $table->dropConstrainedForeignId('quote_id');
            $table->dropColumn([
                'status', 'purpose', 'rush', 'notarization', 'apostille', 'printed_copy', 'customer_phone', 'name_spelling',
                'customer_notes', 'notify_email', 'notify_sms', 'payment_gateway', 'placed_at', 'due_at', 'files_checked_at',
                'translating_at', 'review_at', 'delivered_at', 'cancelled_at', 'cancel_reason',
            ]);
        });
    }
};
