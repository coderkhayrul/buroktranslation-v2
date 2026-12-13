@extends('layouts.admin')

@section('title', 'Edit '.$subject->name)

@section('content')
  @include('admin.partials.page-head', [
      'title' => $subject->name,
      'sub' => $subject->email.' · '.$subject->role->name,
      'crumbs' => ['Admins and roles' => route('admin.admins.index'), $subject->name => null],
  ])

  @include('admin.partials.flash', ['keys' => ['admin']])

  <section class="ad-card">
    @include('admin.admins.partials.form')

    @can('delete', $subject)
    <form method="POST" action="{{ route('admin.admins.destroy', $subject) }}" class="mt-3" data-confirm="Remove {{ $subject->name }}? They will lose access immediately.">
      @csrf
      @method('DELETE')
      <button type="submit" class="btn btn-danger-ad"><i class="fa-solid fa-trash-can"></i>Remove admin</button>
    </form>
    @endcan
  </section>
@endsection
