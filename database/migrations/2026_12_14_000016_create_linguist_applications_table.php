<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('linguist_applications', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('full_name', 120);
            $table->string('email')->index();
            $table->string('phone', 30)->nullable();
            $table->string('country', 60);
            $table->json('language_pairs'); // [{source_language_id, target_language_id}]
            $table->string('experience', 20);
            $table->unsignedTinyInteger('weekly_hours');
            $table->json('specializations')->nullable();
            $table->string('certifications', 255)->nullable();
            $table->string('cv_path');
            $table->string('cv_name', 150);
            $table->string('portfolio_url', 255)->nullable();
            $table->text('note')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('decision_note', 1000)->nullable();
            $table->foreignId('linguist_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('linguist_applications');
    }
};
