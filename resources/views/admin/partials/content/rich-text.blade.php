{{-- HTML body field. Vars: $name, $label, $value; optional $rows, $hint, $basic (FAQ: inline tags only) --}}
<div class="col-12">
  <label class="form-label" for="f_{{ $name }}">{{ $label }}</label>
  <textarea class="form-control font-monospace @error($name) is-invalid @enderror" id="f_{{ $name }}" name="{{ $name }}" rows="{{ $rows ?? 14 }}" spellcheck="true" @error($name) aria-invalid="true" @enderror>{{ old($name, $value) }}</textarea>
  @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
  <div class="form-text">
    {{ $hint ?? '' }}
    @if (! empty($basic))
      HTML allowed: &lt;p&gt;, &lt;strong&gt;, &lt;em&gt;, &lt;ul&gt;/&lt;ol&gt;/&lt;li&gt; and &lt;a href&gt;.
    @else
      HTML allowed: headings (&lt;h2&gt;–&lt;h4&gt;), paragraphs, lists, links, images, tables, blockquotes and code. Scripts, styles, embeds and event attributes are removed on save.
    @endif
  </div>
</div>
