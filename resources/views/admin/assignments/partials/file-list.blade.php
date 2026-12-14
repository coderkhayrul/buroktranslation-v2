{{-- Vars: $files (OrderFile collection), $empty --}}
@if ($files->isEmpty())
  <p class="muted mb-0">{{ $empty }}</p>
@else
  <ul class="sys-list list-unstyled">
    @foreach ($files as $file)
      <li>
        <span><i class="fa-solid {{ $file->kind->icon() }} me-1"></i>{{ $file->name }}<small class="d-block muted">{{ $file->kind->label() }} · {{ $file->sizeLabel() }} · {{ $file->created_at->timezone(config('app.display_timezone'))->format('M j, g:i A') }}</small></span>
        <span class="text-end"><a href="{{ route('admin.order-files.download', $file) }}" class="btn btn-ghost-ad btn-sm" aria-label="Download {{ $file->name }}"><i class="fa-solid fa-download"></i></a></span>
      </li>
    @endforeach
  </ul>
@endif
