@extends('layouts.admin')

@section('title', 'Admins')

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Admins and roles',
      'sub' => 'Who can sign in to the admin panel, and what each role is allowed to do.',
      'crumbs' => ['Admins and roles' => null],
      'actionsView' => 'admin.admins.partials.actions-index',
  ])

  @include('admin.partials.flash', ['keys' => ['admin']])

  <section class="ad-card ad-card-flush" aria-labelledby="adminsTitle">
    @include('admin.admins.partials.tabs')

    <div class="ad-card-head pad">
      <div>
        <h2 id="adminsTitle">Admins</h2>
        <p class="ad-card-sub">{{ $admins->total() }} {{ Str::plural('account', $admins->total()) }}</p>
      </div>
      <form method="GET" action="{{ route('admin.admins.index') }}" class="filter-bar" role="search">
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Search name or email" aria-label="Search admins" maxlength="100"></div>
        <select name="role" class="form-select" aria-label="Filter by role" onchange="this.form.submit()">
          <option value="">All roles</option>
          @foreach ($roles as $role)
            <option value="{{ $role->id }}" @selected($roleId === $role->id)>{{ $role->name }}</option>
          @endforeach
        </select>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Filter</button>
        @if ($search || $roleId)
          <a href="{{ route('admin.admins.index') }}" class="btn btn-ghost-ad btn-sm">Clear</a>
        @endif
      </form>
    </div>

    @if ($admins->isEmpty())
      <div class="tbl-empty"><i class="fa-regular fa-folder-open"></i><p>No admins match this view.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Admin</th>
            <th scope="col">Role</th>
            <th scope="col">Status</th>
            <th scope="col">Last sign-in</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($admins as $item)
          <tr>
            <td class="cell-main">
              <span class="o-cust">
                <span class="o-av" aria-hidden="true">{{ $item->initials() }}</span>
                <span>
                  <strong>{{ $item->name }}@if ($item->is(auth('admin')->user()))<span class="you-chip">You</span>@endif</strong>
                  <small>{{ $item->email }}</small>
                </span>
              </span>
            </td>
            <td class="cell-stack"><span class="role-badge"><i class="fa-solid fa-shield-halved"></i>{{ $item->role->name }}</span></td>
            <td class="cell-inline">
              @if ($item->is_active)
                <span class="status s-done"><i class="fa-solid fa-circle-check"></i>Active</span>
              @else
                <span class="status s-late"><i class="fa-solid fa-ban"></i>Deactivated</span>
              @endif
            </td>
            <td class="cell-inline">
              @if ($item->last_login_at)
                <span class="o-due" title="{{ $item->last_login_at->timezone(config('app.display_timezone', config('app.timezone')))->format('M j, Y g:i A') }}"><i class="fa-regular fa-clock"></i>{{ $item->last_login_at->diffForHumans() }}</span>
              @else
                <span class="muted">Never</span>
              @endif
            </td>
            <td class="col-act">
              @canany(['update', 'delete'], $item)
              <div class="dropdown">
                <button type="button" class="row-menu" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for {{ $item->name }}"><i class="fa-solid fa-ellipsis"></i></button>
                <ul class="dropdown-menu dropdown-menu-end ad-menu">
                  @can('update', $item)
                  <li><a class="dropdown-item" href="{{ route('admin.admins.edit', $item) }}"><i class="fa-solid fa-pen"></i>Edit</a></li>
                  @endcan
                  @can('delete', $item)
                  <li><hr class="dropdown-divider"></li>
                  <li>
                    <form method="POST" action="{{ route('admin.admins.destroy', $item) }}" data-confirm="Remove {{ $item->name }}? They will lose access immediately.">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="dropdown-item text-danger-soft"><i class="fa-solid fa-trash-can"></i>Remove</button>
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
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $admins->firstItem() ?? 0 }}–{{ $admins->lastItem() ?? 0 }} of {{ $admins->total() }}</small>
      {{ $admins->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
