<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('linguists', function (Blueprint $table): void {
            $table->string('country', 60)->nullable()->after('phone');
            $table->json('specializations')->nullable()->after('country');
            $table->unsignedSmallInteger('weekly_capacity_pages')->default(0)->after('specializations');
            // Pay per unit in micro-dollars (1 USD = 1,000,000), so word rates like $0.045 are exact.
            $table->unsignedBigInteger('page_rate_micros')->nullable()->after('weekly_capacity_pages');
            $table->unsignedBigInteger('word_rate_micros')->nullable()->after('page_rate_micros');
            $table->timestamp('nda_signed_at')->nullable()->after('word_rate_micros');
            $table->boolean('is_available')->default(false)->index()->after('nda_signed_at');
            $table->string('payout_method', 20)->nullable()->after('is_available');
            $table->text('payout_details')->nullable()->after('payout_method'); // encrypted JSON
        });

        Schema::create('linguist_language_pairs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('linguist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_language_id')->constrained('languages')->cascadeOnDelete();
            $table->foreignId('target_language_id')->constrained('languages')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['linguist_id', 'source_language_id', 'target_language_id'], 'linguist_pair_unique');
            $table->index(['source_language_id', 'target_language_id'], 'linguist_pair_languages_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('linguist_language_pairs');

        Schema::table('linguists', function (Blueprint $table): void {
            $table->dropIndex(['is_available']);
            $table->dropColumn(['country', 'specializations', 'weekly_capacity_pages', 'page_rate_micros', 'word_rate_micros', 'nda_signed_at', 'is_available', 'payout_method', 'payout_details']);
        });
    }
};
