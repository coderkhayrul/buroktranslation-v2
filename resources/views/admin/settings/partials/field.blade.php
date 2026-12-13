{{-- Text-like input. Vars: $name, $label; optional $value, $type, $col, $hint, $optional, $prefix, $suffix, $attrs (array), $maxCount --}}
@php
    $fieldId = $id ?? 'f_'.$name;
    $fieldValue = old($name, $value ?? '');
@endphp
<div class="{{ $col ?? 'col-md-6' }}">
  <label class="form-label" for="{{ $fieldId }}">{{ $label }}@if (! empty($optional))<span class="opt">optional</span>@endif
    @isset($maxCount)<span class="char-count" data-count-for="{{ $fieldId }}" data-max="{{ $maxCount }}"></span>@endisset
  </label>
  @if (isset($prefix) || isset($suffix))<div class="input-group has-validation">@endif
    @isset($prefix)<span class="input-group-text">{{ $prefix }}</span>@endisset
    <input type="{{ $type ?? 'text' }}" class="form-control @error($name) is-invalid @enderror" id="{{ $fieldId }}" name="{{ $name }}" value="{{ $fieldValue }}" @error($name) aria-invalid="true" aria-describedby="{{ $fieldId }}_error" @enderror @foreach (($attrs ?? []) as $attr => $attrValue) {{ $attr }}="{{ $attrValue }}" @endforeach>
    @isset($suffix)<span class="input-group-text">{{ $suffix }}</span>@endisset
    @error($name)<div class="invalid-feedback d-block" id="{{ $fieldId }}_error">{{ $message }}</div>@enderror
  @if (isset($prefix) || isset($suffix))</div>@endif
  @isset($hint)<div class="form-text">{{ $hint }}</div>@endisset
</div>
