<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Models\Admin;
use App\Models\Role;
use App\Services\Admin\RoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(private readonly RoleService $roles)
    {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', Role::class);

        return view('admin.roles.index', ['roles' => $this->roles->allWithCounts()]);
    }

    public function create(): View
    {
        Gate::authorize('create', Role::class);

        return view('admin.roles.create', [
            'role' => new Role(),
            'groups' => $this->roles->permissionsByGroup(),
            'selected' => [],
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $role = $this->roles->create($request->roleData(), $this->actor($request));

        return redirect()->route('admin.roles.index')->with('status', __('Role :name was created.', ['name' => $role->name]));
    }

    public function edit(Role $role): View
    {
        Gate::authorize('update', $role);

        return view('admin.roles.edit', [
            'role' => $role->loadCount('admins'),
            'groups' => $this->roles->permissionsByGroup(),
            'selected' => $role->permissions()->pluck('permissions.id')->all(),
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $this->roles->update($role, $request->roleData(), $this->actor($request));

        return redirect()->route('admin.roles.index')->with('status', __('Role :name was updated.', ['name' => $role->name]));
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        Gate::authorize('delete', $role);

        $this->roles->delete($role, $this->actor($request));

        return redirect()->route('admin.roles.index')->with('status', __('Role :name was deleted.', ['name' => $role->name]));
    }

    private function actor(Request $request): Admin
    {
        /** @var Admin */
        return $request->user('admin');
    }
}
