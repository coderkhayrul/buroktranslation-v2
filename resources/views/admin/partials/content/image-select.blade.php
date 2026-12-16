{{-- Pick an image from the media library. Vars: $name, $label, $images (Collection<Media>), $selected (?int); optional $hint, $col --}}
@php $current = old($name, $selected); @endphp
<div class="{{ $col ?? 'col-md-6' }}">
  <label class="form-label" for="f_{{ $name }}">{{ $label }}<span class="opt">optional</span></label>
  <select class="form-select @error($name) is-invalid @enderror" id="f_{{ $name }}" name="{{ $name }}">
    <option value="">No image</option>
    @foreach ($images as $image)
      <option value="{{ $image->id }}" @selected((string) $current === (string) $image->id)>#{{ $image->id }} · {{ $image->title ?: $image->original_name }}@if (blank($image->alt)) (no alt text)@endif</option>
    @endforeach
  </select>
  @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
  <div class="form-text">{{ $hint ?? '' }} @can('viewAny', App\Models\Media::class)<a href="{{ route('admin.media.index') }}" target="_blank" rel="noopener">Open the media library</a>@endcan</div>
</div>
