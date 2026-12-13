<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminRequest;
use App\Http\Requests\Admin\UpdateAdminRequest;
use App\Models\Admin;
use App\Models\Role;
use App\Services\Admin\AdminAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function __construct(private readonly AdminAccountService $admins)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Admin::class);

        $search = $request->string('q')->trim()->limit(100, '')->toString() ?: null;
        $roleId = $request->integer('role') ?: null;

        return view('admin.admins.index', [
            'admins' => $this->admins->paginate($search, $roleId),
            'roles' => Role::query()->orderBy('name')->get(['id', 'name']),
            'search' => $search,
            'roleId' => $roleId,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Admin::class);

        return view('admin.admins.create', ['roles' => $this->assignableRoles($this->actor())]);
    }

    public function store(StoreAdminRequest $request): RedirectResponse
    {
        $admin = $this->admins->create($request->adminData(), $this->actor());

        return redirect()->route('admin.admins.index')->with('status', __(':name was added.', ['name' => $admin->name]));
    }

    public function edit(Admin $admin): View
    {
        Gate::authorize('update', $admin);

        return view('admin.admins.edit', [
            'subject' => $admin->load('role'),
            'roles' => $this->assignableRoles($this->actor()),
        ]);
    }

    public function update(UpdateAdminRequest $request, Admin $admin): RedirectResponse
    {
        $this->admins->update($admin, $request->adminData(), $this->actor());

        return redirect()->route('admin.admins.index')->with('status', __(':name was updated.', ['name' => $admin->name]));
    }

    public function destroy(Admin $admin): RedirectResponse
    {
        Gate::authorize('delete', $admin);

        $this->admins->delete($admin, $this->actor());

        return redirect()->route('admin.admins.index')->with('status', __(':name was removed.', ['name' => $admin->name]));
    }

    private function actor(): Admin
    {
        /** @var Admin */
        return request()->user('admin');
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Role> */
    private function assignableRoles(Admin $actor): \Illuminate\Database\Eloquent\Collection
    {
        return Role::query()
            ->when(! $actor->isSuperAdmin(), fn ($q) => $q->where('slug', '!=', Role::SUPER_ADMIN))
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'description']);
    }
}
