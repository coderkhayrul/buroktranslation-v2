@extends('admin.settings.layout')

@section('settings_title', 'Email templates')
@section('settings_sub', 'The wording of emails the site sends. Layout and branding stay the same.')

@section('settings_content')
  @if ($templates->isEmpty())
    <div class="tbl-empty"><i class="fa-regular fa-envelope"></i><p>No templates yet. Run <code>php artisan db:seed --class=EmailTemplateSeeder</code>.</p></div>
  @else
  <div class="table-responsive-ad">
    <table class="ad-table no-check">
      <thead>
        <tr>
          <th scope="col">Template</th>
          <th scope="col">Sent to</th>
          <th scope="col">Status</th>
          <th scope="col">Last edited</th>
          <th scope="col" class="col-act"><span class="visually-hidden">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($templates as $template)
        <tr>
          <td class="cell-main wrap">
            <a href="{{ route('admin.settings.email-templates.edit', $template) }}" class="log-desc text-decoration-none">{{ $template->name }}</a>
            <span class="d-block muted">{{ $template->subject }}</span>
          </td>
          <td class="cell-inline"><span class="perm-chip">{{ Str::ucfirst($template->audience) }}</span></td>
          <td class="cell-inline">
            @if ($template->is_active)
              <span class="status s-done"><i class="fa-solid fa-circle-check"></i>Active</span>
            @else
              <span class="status s-off"><i class="fa-solid fa-pause"></i>Default text</span>
            @endif
          </td>
          <td class="cell-inline">
            <span class="muted">{{ $template->updated_at->diffForHumans() }}@if ($template->editor) by {{ $template->editor->name }}@endif</span>
          </td>
          <td class="col-act">
            <a href="{{ route('admin.settings.email-templates.edit', $template) }}" class="row-menu" aria-label="Edit {{ $template->name }}"><i class="fa-solid fa-pen"></i></a>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <div class="tbl-foot pt-3">
    <small>{{ $templates->total() }} {{ Str::plural('template', $templates->total()) }}</small>
    {{ $templates->links('partials.admin.pagination') }}
  </div>
  @endif
@endsection
