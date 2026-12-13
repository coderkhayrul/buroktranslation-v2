<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_files', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assignment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20); // source | translation | certificate
            $table->string('path'); // private disk, random name
            $table->string('name', 150); // cleaned original name, for display and download
            $table->string('mime', 100);
            $table->unsignedBigInteger('size');
            $table->foreignId('uploaded_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->foreignId('uploaded_by_linguist_id')->nullable()->constrained('linguists')->nullOnDelete();
            $table->timestamps();

            $table->index(['order_id', 'kind']);
            $table->index(['assignment_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_files');
    }
};
