@extends('layouts.admin')

@section('title', 'Roles and permissions')

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Admins and roles',
      'sub' => 'Roles group permissions. Every admin has exactly one role.',
      'crumbs' => ['Admins and roles' => route('admin.admins.index'), 'Roles' => null],
      'actionsView' => 'admin.roles.partials.actions-index',
  ])

  @include('admin.partials.flash', ['keys' => ['role']])

  <section class="ad-card ad-card-flush" aria-labelledby="rolesTitle">
    @include('admin.admins.partials.tabs')

    <div class="ad-card-head pad">
      <div>
        <h2 id="rolesTitle">Roles and permissions</h2>
        <p class="ad-card-sub">{{ $roles->count() }} {{ Str::plural('role', $roles->count()) }}. Built-in roles can be adjusted but not deleted.</p>
      </div>
    </div>

    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Role</th>
            <th scope="col">Permissions</th>
            <th scope="col">Admins</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($roles as $role)
          <tr>
            <td class="cell-main wrap">
              <span class="o-id">{{ $role->name }}
                @if ($role->is_system)<span class="system-chip"><i class="fa-solid fa-lock"></i>Built-in</span>@endif
                <small>{{ $role->description ?: 'No description' }}</small>
              </span>
            </td>
            <td class="cell-inline">
              @if ($role->isSuperAdmin())
                <span class="role-badge"><i class="fa-solid fa-infinity"></i>All permissions</span>
              @else
                <span class="perm-chip">{{ $role->permissions_count }} of {{ count(App\Enums\AdminPermission::cases()) }}</span>
              @endif
            </td>
            <td class="cell-inline"><span class="perm-chip"><i class="fa-solid fa-users"></i> {{ $role->admins_count }}</span></td>
            <td class="col-act">
              @canany(['update', 'delete'], $role)
              <div class="dropdown">
                <button type="button" class="row-menu" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for {{ $role->name }}"><i class="fa-solid fa-ellipsis"></i></button>
                <ul class="dropdown-menu dropdown-menu-end ad-menu">
                  @can('update', $role)
                  <li><a class="dropdown-item" href="{{ route('admin.roles.edit', $role) }}"><i class="fa-solid fa-pen"></i>Edit permissions</a></li>
                  @endcan
                  @can('delete', $role)
                  <li><hr class="dropdown-divider"></li>
                  <li>
                    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" data-confirm="Delete the {{ $role->name }} role?">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="dropdown-item text-danger-soft"><i class="fa-solid fa-trash-can"></i>Delete</button>
                    </form>
                  </li>
                  @endcan
                </ul>
              </div>
              @endcanany
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>
@endsection
