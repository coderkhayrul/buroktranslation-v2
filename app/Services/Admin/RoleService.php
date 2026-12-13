<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Admin;
use App\Models\Permission;
use App\Models\Role;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RoleService
{
    public function __construct(private readonly ActivityLogService $activity)
    {
    }

    /** @return Collection<int, Role> */
    public function allWithCounts(): Collection
    {
        return Role::query()->withCount(['admins', 'permissions'])->orderByDesc('is_system')->orderBy('name')->get();
    }

    /** @return \Illuminate\Support\Collection<string, Collection<int, Permission>> */
    public function permissionsByGroup(): \Illuminate\Support\Collection
    {
        return Permission::query()->orderBy('id')->get()->groupBy('group');
    }

    /**
     * @param  array{name: string, description?: string|null, permissions?: list<int>}  $data
     */
    public function create(array $data, Admin $actor): Role
    {
        $role = DB::transaction(function () use ($data): Role {
            $role = Role::query()->create([
                'name' => $data['name'],
                'slug' => $this->uniqueSlug($data['name']),
                'description' => $data['description'] ?? null,
                'is_system' => false,
            ]);
            $role->permissions()->sync($data['permissions'] ?? []);

            return $role;
        });

        $this->activity->admin('role.created', $actor->name.' created role '.$role->name, $role, [
            'permissions' => $role->permissions()->pluck('slug')->all(),
        ], $actor);

        return $role;
    }

    /**
     * @param  array{name: string, description?: string|null, permissions?: list<int>}  $data
     *
     * @throws ValidationException
     */
    public function update(Role $role, array $data, Admin $actor): Role
    {
        if ($role->isSuperAdmin()) {
            throw ValidationException::withMessages(['name' => __('The Super Admin role always has every permission and cannot be edited.')]);
        }

        return DB::transaction(function () use ($role, $data, $actor): Role {
            $before = $role->permissions()->pluck('slug')->all();

            $role->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ]);
            $role->permissions()->sync($data['permissions'] ?? []);

            $after = $role->permissions()->pluck('slug')->all();

            $this->activity->admin('role.updated', $actor->name.' updated role '.$role->name, $role, [
                'granted' => array_values(array_diff($after, $before)),
                'revoked' => array_values(array_diff($before, $after)),
            ], $actor);

            if ($before !== $after) {
                $this->activity->security('role.permissions_changed', 'Permissions changed for role '.$role->name, $role, [
                    'admins_affected' => $role->admins()->count(),
                ], $actor);
            }

            return $role;
        });
    }

    /** @throws ValidationException */
    public function delete(Role $role, Admin $actor): void
    {
        if ($role->is_system) {
            throw ValidationException::withMessages(['role' => __('Built-in roles cannot be deleted.')]);
        }

        if ($role->admins()->exists()) {
            throw ValidationException::withMessages(['role' => __('Move the admins in this role to another role first.')]);
        }

        $this->activity->admin('role.deleted', $actor->name.' deleted role '.$role->name, $role, [
            'permissions' => $role->permissions()->pluck('slug')->all(),
        ], $actor);

        $role->delete();
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'role';
        $slug = $base;
        $i = 2;

        while (Role::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
