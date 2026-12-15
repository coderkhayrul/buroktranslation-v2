{{-- Vars: $files (OrderFile collection), $empty, $selectable (tick boxes for the deliver form) --}}
@if ($files->isEmpty())
  <p class="muted mb-0">{{ $empty }}</p>
@else
  <ul class="sys-list list-unstyled">
    @foreach ($files as $file)
      @php
          $from = match (true) {
              $file->uploaded_by_linguist_id !== null => 'Linguist',
              $file->uploaded_by_admin_id !== null => 'Team',
              default => 'Customer',
          };
          $counts = array_filter([
              $file->pages ? $file->pages.' '.\Illuminate\Support\Str::plural('page', $file->pages).' (customer)' : null,
              $file->analyzed_pages ? 'about '.$file->analyzed_pages.' (our estimate)' : null,
              $file->words ? number_format($file->words).' words' : null,
          ]);
      @endphp
      <li>
        <span>
          @if ($selectable)
            <input class="form-check-input me-2" type="checkbox" form="deliverForm" name="files[]" value="{{ $file->uuid }}" id="rel_{{ $file->uuid }}" @checked(in_array($file->uuid, old('files', []), true) || (old('files') === null && $file->released_at !== null))>
            <label for="rel_{{ $file->uuid }}"><i class="fa-solid {{ $file->kind->icon() }} me-1"></i>{{ $file->name }}</label>
          @else
            <i class="fa-solid {{ $file->kind->icon() }} me-1"></i>{{ $file->name }}
          @endif
          @if ($file->released_at)<span class="status s-done ms-1">Sent to customer</span>@endif
          <small class="d-block muted">{{ $file->kind->label() }} · {{ $from }} · {{ $file->sizeLabel() }} · {{ $file->created_at->timezone(config('app.display_timezone'))->format('M j, g:i A') }}</small>
          @if ($counts)<small class="d-block muted">{{ implode(' · ', $counts) }}</small>@endif
        </span>
        <span class="text-end text-nowrap">
          @if ($file->canPreview())
            <a href="{{ route('admin.order-files.preview', $file) }}" target="_blank" rel="noopener" class="btn btn-ghost-ad btn-sm" aria-label="Preview {{ $file->name }}"><i class="fa-solid fa-eye"></i></a>
          @endif
          <a href="{{ route('admin.order-files.download', $file) }}" class="btn btn-ghost-ad btn-sm" aria-label="Download {{ $file->name }}"><i class="fa-solid fa-download"></i></a>
        </span>
      </li>
    @endforeach
  </ul>
@endif
