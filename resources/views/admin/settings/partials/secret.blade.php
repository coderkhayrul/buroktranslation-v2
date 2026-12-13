{{-- Credential input: the saved value is never sent to the page. Vars: $name, $label, $saved (bool); optional $col, $hint --}}
@php $fieldId = 'f_'.$name; @endphp
<div class="{{ $col ?? 'col-md-6' }}">
  <label class="form-label" for="{{ $fieldId }}">{{ $label }}
    <span class="secret-state {{ $saved ? 'saved' : 'empty' }}">{{ $saved ? 'Saved' : 'Not set' }}</span>
  </label>
  <input type="password" class="form-control @error($name) is-invalid @enderror" id="{{ $fieldId }}" name="{{ $name }}" autocomplete="new-password" spellcheck="false"
         placeholder="{{ $saved ? 'Leave blank to keep the saved value' : '' }}" @error($name) aria-invalid="true" @enderror>
  @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
  @isset($hint)<div class="form-text">{{ $hint }}</div>@endisset
  @if ($saved)
    <label class="form-check-sm"><input type="checkbox" name="clear_secrets[]" value="{{ $name }}" @checked(in_array($name, (array) old('clear_secrets', []), true))> Remove saved value</label>
  @endif
</div>
