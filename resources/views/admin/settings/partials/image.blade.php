{{-- Image upload with preview. Vars: $name, $label, $url, $accept, $hint; optional $dark (preview on dark brand colour), $col --}}
<div class="{{ $col ?? 'col-md-6' }}">
  <label class="form-label" for="f_{{ $name }}">{{ $label }}<span class="opt">optional</span></label>
  <div class="img-field">
    <span class="img-preview {{ ! empty($dark) ? 'dark' : '' }}" data-preview-for="f_{{ $name }}">
      @if ($url)<img src="{{ $url }}" alt="Current {{ Str::lower($label) }}">@else<i class="fa-regular fa-image" aria-hidden="true"></i>@endif
    </span>
    <div class="img-input">
      <input type="file" class="form-control @error($name) is-invalid @enderror" id="f_{{ $name }}" name="{{ $name }}" accept="{{ $accept }}">
      @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      @if ($url)
        <label class="form-check-sm"><input type="checkbox" name="remove_images[]" value="{{ $name }}"> Remove and use the default</label>
      @endif
    </div>
  </div>
  <div class="form-text">{{ $hint }}</div>
</div>
