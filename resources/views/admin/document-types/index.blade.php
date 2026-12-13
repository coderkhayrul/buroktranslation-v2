@extends('layouts.admin')

@section('title', 'Document types')

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Document types',
      'sub' => 'Documents customers can pick when ordering, grouped as on the "By document" page.',
      'crumbs' => ['Document types' => null],
      'actionsView' => 'admin.document-types.partials.actions-index',
  ])

  <section class="ad-card ad-card-flush" aria-labelledby="docTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="docTitle">All document types</h2>
        <p class="ad-card-sub">{{ $documentTypes->total() }} shown</p>
      </div>
      <form method="GET" action="{{ route('admin.document-types.index') }}" class="filter-bar" role="search">
        @if ($filters['category'])<input type="hidden" name="category" value="{{ $filters['category'] }}">@endif
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Name or description" aria-label="Search document types" maxlength="100"></div>
        <select name="status" class="form-select" aria-label="Filter by status" onchange="this.form.submit()">
          <option value="">Any status</option>
          @foreach (['active' => 'Active', 'inactive' => 'Hidden', 'featured' => 'Featured'] as $value => $label)
            <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
          @endforeach
        </select>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Filter</button>
        @if ($filters['q'] || $filters['status'])<a href="{{ route('admin.document-types.index', array_filter(['category' => $filters['category']])) }}" class="btn btn-ghost-ad btn-sm">Clear</a>@endif
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter by category">
      <a href="{{ route('admin.document-types.index', array_filter(['q' => $filters['q'], 'status' => $filters['status']])) }}" class="tab-line @if (! $filters['category']) active @endif" @if (! $filters['category']) aria-current="page" @endif>All <span>{{ $counts['all'] }}</span></a>
      @foreach (App\Enums\DocumentCategory::cases() as $category)
        @php $active = $filters['category'] === $category->value; @endphp
        <a href="{{ route('admin.document-types.index', array_filter(['category' => $category->value, 'q' => $filters['q'], 'status' => $filters['status']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $category->label() }} <span>{{ $counts[$category->value] ?? 0 }}</span></a>
      @endforeach
    </nav>

    @if ($documentTypes->isEmpty())
      <div class="tbl-empty"><i class="fa-regular fa-file-lines"></i><p>No document types match this view.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Document</th>
            <th scope="col">Category</th>
            <th scope="col">Default service</th>
            <th scope="col">Status</th>
            <th scope="col">Order</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($documentTypes as $type)
          <tr>
            <td class="cell-main wrap">
              <span class="o-cust">
                <span class="o-av" aria-hidden="true"><i class="fa-solid {{ $type->icon }}"></i></span>
                <span>
                  <strong>{{ $type->name }}@if ($type->is_featured)<span class="system-chip ms-1"><i class="fa-solid fa-star"></i>Featured</span>@endif</strong>
                  <small>{{ $type->description ?: '/'.$type->slug }}</small>
                </span>
              </span>
            </td>
            <td class="cell-inline"><span class="perm-chip"><i class="fa-solid {{ $type->category->icon() }}"></i> {{ $type->category->label() }}</span></td>
            <td class="cell-inline"><span class="muted">{{ $type->default_service_type->label() }}</span></td>
            <td class="cell-inline">
              @if ($type->is_active)
                <span class="status s-done"><i class="fa-solid fa-circle-check"></i>Active</span>
              @else
                <span class="status s-off"><i class="fa-solid fa-eye-slash"></i>Hidden</span>
              @endif
            </td>
            <td class="cell-inline"><span class="muted">{{ $type->sort_order }}</span></td>
            <td class="col-act">
              @include('admin.partials.row-actions', [
                  'item' => $type,
                  'label' => $type->name,
                  'editUrl' => route('admin.document-types.edit', $type),
                  'deleteUrl' => route('admin.document-types.destroy', $type),
                  'confirm' => "Remove {$type->name}? To keep it but stop offering it, hide it instead.",
              ])
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $documentTypes->firstItem() ?? 0 }}–{{ $documentTypes->lastItem() ?? 0 }} of {{ $documentTypes->total() }}</small>
      {{ $documentTypes->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
