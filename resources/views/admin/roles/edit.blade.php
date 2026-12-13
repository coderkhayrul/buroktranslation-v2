@extends('layouts.admin')

@section('title', 'Edit '.$role->name)

@section('content')
  @include('admin.partials.page-head', [
      'title' => $role->name,
      'sub' => $role->admins_count.' '.Str::plural('admin', $role->admins_count).' in this role'.($role->is_system ? ' · Built-in role' : ''),
      'crumbs' => ['Admins and roles' => route('admin.admins.index'), 'Roles' => route('admin.roles.index'), $role->name => null],
  ])

  @include('admin.partials.flash', ['keys' => ['role']])

  <section class="ad-card">
    @include('admin.roles.partials.form')

    @can('delete', $role)
    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" class="mt-3" data-confirm="Delete the {{ $role->name }} role?">
      @csrf
      @method('DELETE')
      <button type="submit" class="btn btn-danger-ad"><i class="fa-solid fa-trash-can"></i>Delete role</button>
    </form>
    @endcan
  </section>
@endsection
