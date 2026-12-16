<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** CMS pages, use cases and industries, each with its own SEO metadata. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 20);
            $table->string('title', 160);
            $table->string('slug', 160);
            $table->string('excerpt', 500)->nullable();
            $table->longText('body')->nullable();          // sanitized HTML
            $table->foreignId('featured_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('status', 10)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->string('meta_title', 120)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->string('canonical_url', 255)->nullable();
            $table->string('og_title', 120)->nullable();
            $table->string('og_description', 320)->nullable();
            $table->foreignId('og_image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('noindex')->default(false);

            $table->foreignId('updated_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();

            $table->unique(['type', 'slug']);
            $table->index(['type', 'status', 'sort_order']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_pages');
    }
};
