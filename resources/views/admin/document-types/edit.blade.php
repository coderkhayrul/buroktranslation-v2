@extends('layouts.admin')

@section('title', 'Edit '.$documentType->name)

@section('content')
  @include('admin.partials.page-head', [
      'title' => $documentType->name,
      'sub' => $documentType->category->label().' · /'.$documentType->slug,
      'crumbs' => ['Document types' => route('admin.document-types.index'), $documentType->name => null],
  ])

  <section class="ad-card">
    @include('admin.document-types.partials.form')

    @can('delete', $documentType)
    <form method="POST" action="{{ route('admin.document-types.destroy', $documentType) }}" class="mt-3" data-confirm="Remove {{ $documentType->name }}? To keep it but stop offering it, hide it instead.">
      @csrf
      @method('DELETE')
      <button type="submit" class="btn btn-danger-ad"><i class="fa-solid fa-trash-can"></i>Remove document type</button>
    </form>
    @endcan
  </section>
@endsection
