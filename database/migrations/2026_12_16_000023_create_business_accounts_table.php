<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Business accounts: one company with team members (users), custom rates and Net-30 billing.
 * Existing business customers become the owner of an account named after their company.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('billing_email', 190);
            $table->string('phone', 40)->nullable();
            $table->string('tax_id', 60)->nullable();
            $table->string('address_line', 190)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('postal_code', 30)->nullable();
            $table->string('country', 100)->nullable();
            $table->unsignedInteger('page_rate_cents')->nullable();   // certified, per page; null = standard price
            $table->unsignedInteger('word_rate_micros')->nullable();  // standard, per word; null = standard price
            $table->boolean('net_terms')->default(false);              // may order now and pay on the monthly invoice
            $table->unsignedTinyInteger('net_terms_days')->default(30);
            $table->unsignedSmallInteger('seat_limit')->default(5);
            $table->string('status', 12)->default('active')->index();
            $table->text('notes')->nullable();                          // for the team only
            $table->timestamps();

            $table->index('name');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('business_account_id')->nullable()->after('company_name')->constrained()->nullOnDelete();
            $table->string('team_role', 10)->nullable()->after('business_account_id');
            $table->string('status', 12)->default('active')->after('team_role')->index();
            $table->string('ship_address_line', 190)->nullable()->after('phone');
            $table->string('ship_city', 100)->nullable()->after('ship_address_line');
            $table->string('ship_postal_code', 30)->nullable()->after('ship_city');
            $table->string('ship_country', 100)->nullable()->after('ship_postal_code');
        });

        Schema::create('business_invitations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_account_id')->constrained()->cascadeOnDelete();
            $table->string('email', 190);
            $table->string('role', 10);
            $table->char('token_hash', 64)->unique();
            $table->foreignId('invited_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->unique(['business_account_id', 'email']);
            $table->index('email');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('business_account_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->timestamp('revision_requested_at')->nullable()->after('cancelled_at');
            $table->timestamp('files_deleted_at')->nullable()->after('revision_requested_at');
        });

        Schema::table('invoices', function (Blueprint $table): void {
            $table->foreignId('business_account_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });

        // A payment pays one order, or one monthly invoice (Net-30).
        Schema::table('payments', function (Blueprint $table): void {
            $table->foreignId('order_id')->nullable()->change();
            $table->foreignId('invoice_id')->nullable()->after('order_id')->constrained()->restrictOnDelete();
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('invoice_id');
        });
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('business_account_id');
        });
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('business_account_id');
            $table->dropColumn(['revision_requested_at', 'files_deleted_at']);
        });
        Schema::dropIfExists('business_invitations');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('business_account_id');
            $table->dropIndex(['status']);
            $table->dropColumn(['team_role', 'status', 'ship_address_line', 'ship_city', 'ship_postal_code', 'ship_country']);
        });
        Schema::dropIfExists('business_accounts');
    }

    /** Each existing business customer owns a new account; their orders and invoices move with them. */
    private function backfill(): void
    {
        DB::table('users')->where('account_type', 'business')->whereNull('business_account_id')->orderBy('id')
            ->each(function (object $user): void {
                $accountId = DB::table('business_accounts')->insertGetId([
                    'name' => $user->company_name ?: trim($user->first_name.' '.$user->last_name),
                    'billing_email' => $user->email,
                    'phone' => $user->phone,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('users')->where('id', $user->id)->update(['business_account_id' => $accountId, 'team_role' => 'owner']);
                DB::table('orders')->where('user_id', $user->id)->update(['business_account_id' => $accountId]);
                DB::table('invoices')->where('user_id', $user->id)->update(['business_account_id' => $accountId]);
            });
    }
};
