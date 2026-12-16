@extends('layouts.admin')

@section('title', 'FAQ categories')

@php $editing = $category->exists; @endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'FAQ categories',
      'sub' => 'Removing a category keeps its questions, without a category.',
      'crumbs' => ['FAQ' => route('admin.faqs.index'), 'Categories' => null],
  ])

  <div class="row g-3">
    <div class="col-lg-7">
      <section class="ad-card ad-card-flush" aria-labelledby="fcList">
        <div class="ad-card-head pad"><h2 id="fcList">Categories</h2></div>
        @if ($categories->isEmpty())
          <div class="tbl-empty"><i class="fa-solid fa-folder"></i><p>No categories yet.</p></div>
        @else
        <div class="table-responsive-ad">
          <table class="ad-table no-check">
            <thead><tr><th scope="col">Name</th><th scope="col">Questions</th><th scope="col">Order</th><th scope="col" class="col-act"><span class="visually-hidden">Actions</span></th></tr></thead>
            <tbody>
              @foreach ($categories as $row)
              <tr>
                <td class="cell-main"><span class="o-id">{{ $row->name }}<small>{{ $row->slug }}</small></span></td>
                <td class="cell-inline">{{ $row->faqs_count }}</td>
                <td class="cell-inline"><span class="muted">{{ $row->sort_order }}</span></td>
                <td class="col-act">
                  @include('admin.partials.row-actions', ['item' => $row, 'label' => $row->name, 'editUrl' => route('admin.faq-categories.edit', $row), 'deleteUrl' => route('admin.faq-categories.destroy', $row), 'confirm' => "Remove {$row->name}? Its questions stay, without a category."])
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
        <form method="POST" action="{{ $editing ? route('admin.faq-categories.update', $category) : route('admin.faq-categories.store') }}" class="ad-form" novalidate>
          @csrf
          @if ($editing) @method('PUT') @endif
          <div class="row g-3">
            @include('admin.settings.partials.field', ['name' => 'name', 'label' => 'Name', 'col' => 'col-12', 'value' => $category->name, 'attrs' => ['maxlength' => 80, 'required' => 'required']])
            @include('admin.settings.partials.field', ['name' => 'slug', 'label' => 'URL slug', 'col' => 'col-12', 'value' => $category->slug, 'optional' => true, 'hint' => 'Left empty, it is made from the name.', 'attrs' => ['maxlength' => 100, 'spellcheck' => 'false']])
            @include('admin.settings.partials.field', ['name' => 'sort_order', 'label' => 'Sort order', 'col' => 'col-12', 'type' => 'number', 'value' => $category->sort_order ?? 0, 'attrs' => ['min' => 0, 'max' => 65535]])
          </div>
          <div class="ad-form-actions">
            <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>{{ $editing ? 'Save category' : 'Add category' }}</button>
            @if ($editing)<a href="{{ route('admin.faq-categories.index') }}" class="btn btn-ghost-ad">Cancel</a>@endif
          </div>
        </form>
      </section>
    </div>
  </div>
@endsection
