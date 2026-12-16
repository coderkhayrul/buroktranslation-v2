{{-- One labelled input with its error. Expects: name, label; optional: value, type, col, hint, optional, attrs, id. --}}
@php $fieldId = $id ?? 'f_'.$name; @endphp
<div class="{{ $col ?? 'col-md-6' }}">
  <label class="form-label" for="{{ $fieldId }}">{{ $label }}@if ($optional ?? false) <span class="text-muted fw-normal">(optional)</span>@endif</label>
  <input type="{{ $type ?? 'text' }}" class="form-control @error($name, $bag ?? 'default') is-invalid @enderror" id="{{ $fieldId }}" name="{{ $name }}"
    @if (($type ?? 'text') !== 'password') value="{{ old($name, $value ?? '') }}" @endif {!! $attrs ?? '' !!}>
  @error($name, $bag ?? 'default')<div class="invalid-feedback">{{ $message }}</div>@enderror
  @if ($hint ?? null)<div class="form-text">{{ $hint }}</div>@endif
</div>
