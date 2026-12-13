<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Creates the first Super Admin from SEED_SUPER_ADMIN_* in .env.
 * Skipped when those values are missing or the account already exists.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('seeding.super_admin.email');
        $password = config('seeding.super_admin.password');

        if (blank($email) || blank($password)) {
            $this->command?->warn('SuperAdminSeeder skipped: set SEED_SUPER_ADMIN_EMAIL and SEED_SUPER_ADMIN_PASSWORD in .env.');

            return;
        }

        if (Admin::query()->where('email', $email)->exists()) {
            return;
        }

        Admin::query()->create([
            'role_id' => Role::query()->where('slug', Role::SUPER_ADMIN)->firstOrFail()->id,
            'name' => config('seeding.super_admin.name'),
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);
    }
}
