<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('first_name', 100)->after('id');
            $table->string('last_name', 100)->after('first_name');
            $table->string('account_type', 20)->default('personal')->after('last_name')->index();
            $table->string('company_name', 150)->nullable()->after('account_type');
            $table->string('phone', 30)->nullable()->after('email');
            $table->boolean('newsletter_opt_in')->default(false)->after('password');
            $table->timestamp('last_login_at')->nullable()->after('remember_token');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['account_type']);
            $table->dropIndex(['created_at']);
            $table->dropColumn(['first_name', 'last_name', 'account_type', 'company_name', 'phone', 'newsletter_opt_in', 'last_login_at', 'last_login_ip']);
        });
    }
};
