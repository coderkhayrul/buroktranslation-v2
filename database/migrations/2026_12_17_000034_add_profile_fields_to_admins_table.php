<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** My profile / Account settings for staff: contact details, avatar, own timezone, password age. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table): void {
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('job_title', 80)->nullable()->after('phone');
            $table->string('bio', 500)->nullable()->after('job_title');
            $table->string('timezone', 64)->nullable()->after('bio');
            $table->string('avatar_path')->nullable()->after('timezone');
            $table->timestamp('password_changed_at')->nullable()->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table): void {
            $table->dropColumn(['phone', 'job_title', 'bio', 'timezone', 'avatar_path', 'password_changed_at']);
        });
    }
};
