<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('error_pages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('code')->unique();
            $table->string('badge', 40);
            $table->string('title', 120);
            $table->string('message', 500);
            $table->string('primary_label', 40);
            $table->string('primary_url', 255);
            $table->string('secondary_label', 40)->nullable();
            $table->string('secondary_url', 255)->nullable();
            $table->boolean('show_support')->default(false);
            $table->string('icon', 40)->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_pages');
    }
};
