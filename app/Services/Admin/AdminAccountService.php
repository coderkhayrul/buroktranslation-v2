<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Admin;
use App\Models\Role;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminAccountService
{
    public function __construct(private readonly ActivityLogService $activity)
    {
    }

    /**
     * @return LengthAwarePaginator<int, Admin>
     */
    public function paginate(?string $search, ?int $roleId, int $perPage = 20): LengthAwarePaginator
    {
        return Admin::query()
            ->with('role:id,name,slug')
            ->when($search, fn ($q, string $s) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$s.'%')
                ->orWhere('email', 'like', '%'.$s.'%')))
            ->when($roleId, fn ($q, int $id) => $q->where('role_id', $id))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array{name: string, email: string, role_id: int, password: string, is_active?: bool}  $data
     */
    public function create(array $data, Admin $actor): Admin
    {
        $admin = DB::transaction(fn (): Admin => Admin::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role_id' => $data['role_id'],
            'password' => $data['password'],
            'is_active' => $data['is_active'] ?? true,
        ]));

        $this->activity->admin('admin.created', $actor->name.' added admin '.$admin->name, $admin, [
            'email' => $admin->email,
            'role' => $admin->role->name,
            'is_active' => $admin->is_active,
        ], $actor);

        return $admin;
    }

    /**
     * @param  array{name: string, email: string, role_id: int, password?: string|null, is_active?: bool}  $data
     *
     * @throws ValidationException
     */
    public function update(Admin $admin, array $data, Admin $actor): Admin
    {
        return DB::transaction(function () use ($admin, $data, $actor): Admin {
            $admin = Admin::query()->lockForUpdate()->with('role')->findOrFail($admin->getKey());
            $newRole = Role::query()->findOrFail($data['role_id']);
            $isActive = (bool) ($data['is_active'] ?? false);

            if ($admin->is($actor) && (! $isActive || $newRole->id !== $admin->role_id)) {
                throw ValidationException::withMessages(['role_id' => __('You cannot change your own role or deactivate your own account.')]);
            }

            $losesSuperAdmin = $admin->isSuperAdmin() && (! $newRole->isSuperAdmin() || ! $isActive);
            if ($losesSuperAdmin) {
                $this->ensureAnotherActiveSuperAdmin($admin);
            }

            $before = ['name' => $admin->name, 'email' => $admin->email, 'role' => $admin->role->name, 'is_active' => $admin->is_active];

            $admin->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'role_id' => $newRole->id,
                'is_active' => $isActive,
            ]);

            $passwordChanged = filled($data['password'] ?? null);
            if ($passwordChanged) {
                $admin->password = $data['password'];
                $admin->setRememberToken(null);
            }

            $admin->save();
            $admin->setRelation('role', $newRole);

            $after = ['name' => $admin->name, 'email' => $admin->email, 'role' => $newRole->name, 'is_active' => $admin->is_active];
            $changes = array_keys(array_diff_assoc(array_map('strval', $after), array_map('strval', $before)));

            $this->activity->admin('admin.updated', $actor->name.' updated admin '.$admin->name, $admin, [
                'changed' => $changes,
                'before' => array_intersect_key($before, array_flip($changes)),
                'after' => array_intersect_key($after, array_flip($changes)),
                'password_changed' => $passwordChanged,
            ], $actor);

            if (in_array('role', $changes, true) || in_array('is_active', $changes, true) || $passwordChanged) {
                $this->activity->security('admin.access_changed', 'Access changed for admin '.$admin->name, $admin, [
                    'role' => $newRole->name,
                    'is_active' => $admin->is_active,
                    'password_changed' => $passwordChanged,
                ], $actor);
            }

            return $admin;
        });
    }

    /** @throws ValidationException */
    public function delete(Admin $admin, Admin $actor): void
    {
        DB::transaction(function () use ($admin, $actor): void {
            $admin = Admin::query()->lockForUpdate()->with('role')->findOrFail($admin->getKey());

            if ($admin->is($actor)) {
                throw ValidationException::withMessages(['admin' => __('You cannot remove your own account.')]);
            }

            if ($admin->isSuperAdmin()) {
                $this->ensureAnotherActiveSuperAdmin($admin);
            }

            $this->activity->admin('admin.deleted', $actor->name.' removed admin '.$admin->name, $admin, [
                'email' => $admin->email,
                'role' => $admin->role->name,
            ], $actor);

            $admin->delete();
        });
    }

    /** @throws ValidationException */
    private function ensureAnotherActiveSuperAdmin(Admin $admin): void
    {
        $others = Admin::query()
            ->active()
            ->whereKeyNot($admin->getKey())
            ->whereHas('role', fn ($q) => $q->where('slug', Role::SUPER_ADMIN))
            ->exists();

        if (! $others) {
            throw ValidationException::withMessages(['role_id' => __('At least one active Super Admin must remain.')]);
        }
    }
}
