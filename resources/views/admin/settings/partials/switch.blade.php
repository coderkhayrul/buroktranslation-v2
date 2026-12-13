{{-- On/off setting (a hidden 0 is sent when unticked). Vars: $name, $label, $checked; optional $hint, $class, $attrs --}}
<label class="ad-switch {{ $class ?? '' }}" for="f_{{ $name }}">
  <input type="hidden" name="{{ $name }}" value="0">
  <input class="form-check-input" type="checkbox" role="switch" id="f_{{ $name }}" name="{{ $name }}" value="1" @checked(old($name, $checked)) @foreach (($attrs ?? []) as $attr => $attrValue) {{ $attr }}="{{ $attrValue }}" @endforeach>
  <span><strong>{{ $label }}</strong>@isset($hint)<small>{{ $hint }}</small>@endisset</span>
</label>
