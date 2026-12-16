@extends('layouts.admin')

@section('title', 'Blog categories')

@php $editing = $category->exists; @endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Blog categories',
      'sub' => 'Removing a category keeps its posts, without a category.',
      'crumbs' => ['Blog' => route('admin.blog.index'), 'Categories' => null],
  ])

  <div class="row g-3">
    <div class="col-lg-7">
      <section class="ad-card ad-card-flush" aria-labelledby="bcList">
        <div class="ad-card-head pad"><h2 id="bcList">Categories</h2></div>
        @if ($categories->isEmpty())
          <div class="tbl-empty"><i class="fa-solid fa-folder"></i><p>No categories yet.</p></div>
        @else
        <div class="table-responsive-ad">
          <table class="ad-table no-check">
            <thead><tr><th scope="col">Name</th><th scope="col">Posts</th><th scope="col">Order</th><th scope="col" class="col-act"><span class="visually-hidden">Actions</span></th></tr></thead>
            <tbody>
              @foreach ($categories as $row)
              <tr>
                <td class="cell-main"><span class="o-id">{{ $row->name }}<small>{{ $row->slug }}</small></span></td>
                <td class="cell-inline">{{ $row->posts_count }}</td>
                <td class="cell-inline"><span class="muted">{{ $row->sort_order }}</span></td>
                <td class="col-act">
                  @include('admin.partials.row-actions', ['item' => $row, 'label' => $row->name, 'editUrl' => route('admin.blog-categories.edit', $row), 'deleteUrl' => route('admin.blog-categories.destroy', $row), 'confirm' => "Remove {$row->name}? Its posts stay, without a category."])
                </td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        @endif
      </section>
    </div>

    <div class="col-lg-5">
      <section class="ad-card h-auto" aria-labelledby="bcForm">
        <div class="ad-card-head p-0 mb-3"><h2 id="bcForm">{{ $editing ? 'Edit '.$category->name : 'Add category' }}</h2></div>
        <form method="POST" action="{{ $editing ? route('admin.blog-categories.update', $category) : route('admin.blog-categories.store') }}" class="ad-form" novalidate>
          @csrf
          @if ($editing) @method('PUT') @endif
          <div class="row g-3">
            @include('admin.settings.partials.field', ['name' => 'name', 'label' => 'Name', 'col' => 'col-12', 'value' => $category->name, 'attrs' => ['maxlength' => 80, 'required' => 'required']])
            @include('admin.settings.partials.field', ['name' => 'slug', 'label' => 'URL slug', 'col' => 'col-12', 'value' => $category->slug, 'optional' => true, 'hint' => 'Left empty, it is made from the name.', 'attrs' => ['maxlength' => 100, 'spellcheck' => 'false']])
            <div class="col-12">
              <label class="form-label" for="f_description">Description<span class="opt">optional</span></label>
              <textarea class="form-control @error('description') is-invalid @enderror" id="f_description" name="description" rows="2" maxlength="300">{{ old('description', $category->description) }}</textarea>
              @error('description')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            @include('admin.settings.partials.field', ['name' => 'sort_order', 'label' => 'Sort order', 'col' => 'col-12', 'type' => 'number', 'value' => $category->sort_order ?? 0, 'attrs' => ['min' => 0, 'max' => 65535]])
          </div>
          <div class="ad-form-actions">
            <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>{{ $editing ? 'Save category' : 'Add category' }}</button>
            @if ($editing)<a href="{{ route('admin.blog-categories.index') }}" class="btn btn-ghost-ad">Cancel</a>@endif
          </div>
        </form>
      </section>
    </div>
  </div>
@endsection
