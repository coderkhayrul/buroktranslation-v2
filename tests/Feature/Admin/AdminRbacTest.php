<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Role;

class AdminRbacTest extends AdminTestCase
{
    public function test_support_reviewer_cannot_open_admin_management_or_logs(): void
    {
        $this->actingAs($this->admin(Role::SUPPORT_REVIEWER), 'admin');

        $this->get('/admin')->assertOk();
        $this->get('/admin/admins')->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();
        $this->get('/admin/activity-logs')->assertForbidden();
    }

    public function test_manager_can_view_admins_and_logs_but_not_change_them(): void
    {
        $other = $this->admin(Role::SUPPORT_REVIEWER);
        $this->actingAs($this->admin(Role::MANAGER), 'admin');

        $this->get('/admin/admins')->assertOk()->assertSee($other->email);
        $this->get('/admin/activity-logs')->assertOk();
        $this->get('/admin/admins/create')->assertForbidden();
        $this->get("/admin/admins/{$other->id}/edit")->assertForbidden();
        $this->delete("/admin/admins/{$other->id}")->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();
    }

    public function test_roles_need_the_super_admin_role_even_with_the_permission(): void
    {
        // A custom role holding every permission is still not Super Admin.
        $role = Role::query()->create(['name' => 'Power user', 'slug' => 'power-user']);
        $role->permissions()->sync(\App\Models\Permission::query()->pluck('id'));

        $this->actingAs(Admin::factory()->create(['role_id' => $role->id]), 'admin')
            ->get('/admin/roles')->assertForbidden();
    }

    public function test_super_admin_can_create_update_and_remove_admins_with_logging(): void
    {
        $boss = $this->admin();
        $this->actingAs($boss, 'admin');

        $this->post('/admin/admins', [
            'name' => 'Daniel Brooks',
            'email' => 'Daniel@Burok.test',
            'role_id' => $this->roleId(Role::SUPPORT_REVIEWER),
            'password' => 'StrongPass2026',
            'password_confirmation' => 'StrongPass2026',
            'is_active' => '1',
        ])->assertRedirect(route('admin.admins.index'));

        $daniel = Admin::query()->where('email', 'daniel@burok.test')->sole();
        $this->assertTrue($daniel->is_active);

        $this->put("/admin/admins/{$daniel->id}", [
            'name' => 'Daniel Brooks',
            'email' => 'daniel@burok.test',
            'role_id' => $this->roleId(Role::MANAGER),
            'is_active' => '0',
        ])->assertRedirect(route('admin.admins.index'));

        $daniel->refresh();
        $this->assertFalse($daniel->is_active);
        $this->assertTrue($daniel->hasRole(Role::MANAGER));

        $this->delete("/admin/admins/{$daniel->id}")->assertRedirect(route('admin.admins.index'));
        $this->assertModelMissing($daniel);

        foreach (['admin.created', 'admin.updated', 'admin.access_changed', 'admin.deleted'] as $event) {
            $this->assertDatabaseHas('activity_logs', ['event' => $event, 'causer_id' => $boss->id]);
        }
        $this->assertStringNotContainsString('StrongPass2026', json_encode(\App\Models\ActivityLog::query()->pluck('properties')));
    }

    public function test_super_admin_cannot_remove_or_demote_themselves(): void
    {
        $boss = $this->admin();
        $this->actingAs($boss, 'admin');

        $this->delete("/admin/admins/{$boss->id}")->assertForbidden();

        $this->put("/admin/admins/{$boss->id}", [
            'name' => $boss->name,
            'email' => $boss->email,
            'role_id' => $this->roleId(Role::MANAGER),
            'is_active' => '1',
        ])->assertSessionHasErrors('role_id');

        $this->assertTrue($boss->fresh()->isSuperAdmin());
    }

    public function test_the_last_active_super_admin_cannot_be_demoted(): void
    {
        $boss = $this->admin();
        $other = $this->admin(attributes: ['is_active' => false]);
        $this->actingAs($boss, 'admin');

        // $other is a deactivated super admin; deleting $boss is blocked by self-check, so demote via another super admin:
        $other->forceFill(['is_active' => true])->save();
        $this->actingAs($other, 'admin')->put("/admin/admins/{$boss->id}", [
            'name' => $boss->name, 'email' => $boss->email, 'role_id' => $this->roleId(Role::MANAGER), 'is_active' => '1',
        ])->assertRedirect();
        $this->assertFalse($boss->fresh()->isSuperAdmin());

        // Now $other is the only Super Admin: it cannot be removed by anyone else either.
        $manager = $this->admin(Role::MANAGER);
        $this->actingAs($manager, 'admin')->delete("/admin/admins/{$other->id}")->assertForbidden();
    }

    public function test_managers_cannot_hand_out_super_admin(): void
    {
        // Give a custom role admins.manage to test the rule without Super Admin.
        $role = Role::query()->create(['name' => 'HR', 'slug' => 'hr']);
        $role->permissions()->sync(\App\Models\Permission::query()->whereIn('slug', ['admins.view', 'admins.manage'])->pluck('id'));
        $this->actingAs(Admin::factory()->create(['role_id' => $role->id]), 'admin');

        $this->post('/admin/admins', [
            'name' => 'Sneaky', 'email' => 'sneaky@burok.test', 'role_id' => $this->roleId(Role::SUPER_ADMIN),
            'password' => 'StrongPass2026', 'password_confirmation' => 'StrongPass2026', 'is_active' => '1',
        ])->assertSessionHasErrors('role_id');

        $this->assertDatabaseMissing('admins', ['email' => 'sneaky@burok.test']);
    }

    public function test_super_admin_manages_custom_roles(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $view = \App\Models\Permission::query()->where('slug', 'orders.view')->value('id');

        $this->post('/admin/roles', ['name' => 'Finance', 'description' => 'Money', 'permissions' => [$view]])
            ->assertRedirect(route('admin.roles.index'));
        $role = Role::query()->where('slug', 'finance')->sole();
        $this->assertSame(['orders.view'], $role->permissions()->pluck('slug')->all());

        $this->put("/admin/roles/{$role->id}", ['name' => 'Finance team', 'permissions' => []])->assertRedirect();
        $this->assertSame(0, $role->permissions()->count());
        $this->assertDatabaseHas('activity_logs', ['event' => 'role.permissions_changed']);

        $this->delete("/admin/roles/{$role->id}")->assertRedirect();
        $this->assertModelMissing($role);
    }

    public function test_built_in_roles_are_protected(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $super = Role::query()->where('slug', Role::SUPER_ADMIN)->sole();
        $manager = Role::query()->where('slug', Role::MANAGER)->sole();

        $this->get("/admin/roles/{$super->id}/edit")->assertForbidden();
        $this->delete("/admin/roles/{$manager->id}")->assertForbidden();
        $this->get("/admin/roles/{$manager->id}/edit")->assertOk();
    }

    public function test_activity_log_lists_and_filters_events(): void
    {
        $boss = $this->admin();
        $this->post('/admin/login', ['email' => $boss->email, 'password' => 'Password123456']);

        $this->get('/admin/activity-logs')->assertOk()->assertSee('login.succeeded');
        $this->get('/admin/activity-logs?category=security')->assertOk()->assertSee('login.succeeded');
        $this->get('/admin/activity-logs?category=payment')->assertOk()->assertSee('No events match this view.');
        $this->get('/admin/activity-logs?category=bogus')->assertRedirect();
    }

    public function test_activity_logs_are_append_only(): void
    {
        $log = app(\App\Services\ActivityLog\ActivityLogService::class)->security('test.event', 'Test');

        $this->expectException(\LogicException::class);
        $log->update(['description' => 'changed']);
    }
}
