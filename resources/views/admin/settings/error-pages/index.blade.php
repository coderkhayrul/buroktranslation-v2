@extends('admin.settings.layout')

@section('settings_title', 'Error pages')
@section('settings_sub', 'What visitors see when a page is missing, needs a sign-in, or the website has a problem.')

@section('settings_content')
  <div class="table-responsive-ad">
    <table class="ad-table no-check">
      <thead>
        <tr>
          <th scope="col">Page</th>
          <th scope="col">Code</th>
          <th scope="col">Status</th>
          <th scope="col">Last edited</th>
          <th scope="col" class="col-act"><span class="visually-hidden">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($pages as $page)
        <tr>
          <td class="cell-main wrap">
            <a href="{{ route('admin.settings.error-pages.edit', $page->code) }}" class="log-desc text-decoration-none">{{ $page->badge }}</a>
            <span class="d-block muted">{{ $page->title }}</span>
          </td>
          <td class="cell-inline"><span class="perm-chip">{{ $page->code }}</span></td>
          <td class="cell-inline">
            @if ($page->is_enabled)
              <span class="status s-done"><i class="fa-solid fa-circle-check"></i>Active</span>
            @else
              <span class="status s-off"><i class="fa-solid fa-pause"></i>Default text</span>
            @endif
          </td>
          <td class="cell-inline">
            <span class="muted">@if ($page->editor){{ $page->updated_at->diffForHumans() }} by {{ $page->editor->name }}@else Not edited yet @endif</span>
          </td>
          <td class="col-act">
            <a href="{{ route('admin.settings.error-pages.edit', $page->code) }}" class="row-menu" aria-label="Edit the {{ $page->code }} page"><i class="fa-solid fa-pen"></i></a>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endsection
