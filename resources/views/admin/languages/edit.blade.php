@extends('layouts.admin')

@section('title', 'Edit '.$language->name_en)

@section('content')
  @include('admin.partials.page-head', [
      'title' => $language->name_en,
      'sub' => $language->name_native.' · '.$language->code,
      'crumbs' => ['Languages' => route('admin.languages.index'), $language->name_en => null],
  ])

  <section class="ad-card">
    @include('admin.languages.partials.form')

    @can('delete', $language)
    <form method="POST" action="{{ route('admin.languages.destroy', $language) }}" class="mt-3" data-confirm="Remove {{ $language->name_en }}? To keep it but stop offering it, hide it instead.">
      @csrf
      @method('DELETE')
      <button type="submit" class="btn btn-danger-ad"><i class="fa-solid fa-trash-can"></i>Remove language</button>
    </form>
    @endcan
  </section>
@endsection
