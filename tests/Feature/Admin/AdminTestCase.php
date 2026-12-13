<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AdminTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function admin(string $role = Role::SUPER_ADMIN, array $attributes = []): Admin
    {
        return Admin::factory()->role($role)->create($attributes);
    }

    protected function roleId(string $slug): int
    {
        return Role::query()->where('slug', $slug)->value('id');
    }
}
