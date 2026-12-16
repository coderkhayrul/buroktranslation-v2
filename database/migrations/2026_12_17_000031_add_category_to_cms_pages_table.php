<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Topic of a use case ("Immigration", "Education"…), used by the filters on /use-cases. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_pages', function (Blueprint $table): void {
            $table->string('category', 40)->nullable()->after('slug');
            $table->index(['type', 'category']);
        });
    }

    public function down(): void
    {
        Schema::table('cms_pages', function (Blueprint $table): void {
            $table->dropIndex(['type', 'category']);
            $table->dropColumn('category');
        });
    }
};
