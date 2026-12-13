{{-- Editable language pairs. Vars: $pairs (list of [source_language_id, target_language_id]), $languages --}}
@php
    $rows = old('pairs', $pairs);
    $rows = $rows === [] ? [['source_language_id' => null, 'target_language_id' => null]] : array_values($rows);
    $select = function (string $name, ?string $selected, string $label) use ($languages): string {
        $html = '<option value="">'.e($label).'</option>';
        foreach ($languages as $language) {
            $html .= '<option value="'.$language->id.'"'.((string) $language->id === (string) $selected ? ' selected' : '').'>'.e($language->name_en).'</option>';
        }
        return $html;
    };
@endphp
<div data-repeater data-max="20">
  @error('pairs')<div class="ad-flash error mb-2" role="alert"><i class="fa-solid fa-circle-exclamation"></i><p>{{ $message }}</p></div>@enderror
  @foreach ($rows as $i => $pair)
    <div class="row g-2 align-items-end mb-2" data-repeater-row>
      <div class="col">
        <label class="form-label" for="pair_{{ $i }}_from">From</label>
        <select class="form-select @error("pairs.$i.source_language_id") is-invalid @enderror" id="pair_{{ $i }}_from" name="pairs[{{ $i }}][source_language_id]">{!! $select("pairs[$i][source_language_id]", (string) ($pair['source_language_id'] ?? ''), 'Language') !!}</select>
      </div>
      <div class="col-auto pb-2" aria-hidden="true"><i class="fa-solid fa-arrow-right muted"></i></div>
      <div class="col">
        <label class="form-label" for="pair_{{ $i }}_to">Into</label>
        <select class="form-select @error("pairs.$i.target_language_id") is-invalid @enderror" id="pair_{{ $i }}_to" name="pairs[{{ $i }}][target_language_id]">{!! $select("pairs[$i][target_language_id]", (string) ($pair['target_language_id'] ?? ''), 'Language') !!}</select>
      </div>
      <div class="col-auto"><button type="button" class="btn btn-ghost-ad" data-repeater-remove aria-label="Remove this language pair"><i class="fa-solid fa-trash-can"></i></button></div>
      @if ($errors->has("pairs.$i.source_language_id") || $errors->has("pairs.$i.target_language_id"))
        <div class="col-12"><div class="invalid-feedback d-block">{{ $errors->first("pairs.$i.target_language_id") ?: $errors->first("pairs.$i.source_language_id") }}</div></div>
      @endif
    </div>
  @endforeach
  <template data-repeater-template>
    <div class="row g-2 align-items-end mb-2" data-repeater-row>
      <div class="col">
        <label class="form-label" for="pair___INDEX___from">From</label>
        <select class="form-select" id="pair___INDEX___from" name="pairs[__INDEX__][source_language_id]">{!! $select('', null, 'Language') !!}</select>
      </div>
      <div class="col-auto pb-2" aria-hidden="true"><i class="fa-solid fa-arrow-right muted"></i></div>
      <div class="col">
        <label class="form-label" for="pair___INDEX___to">Into</label>
        <select class="form-select" id="pair___INDEX___to" name="pairs[__INDEX__][target_language_id]">{!! $select('', null, 'Language') !!}</select>
      </div>
      <div class="col-auto"><button type="button" class="btn btn-ghost-ad" data-repeater-remove aria-label="Remove this language pair"><i class="fa-solid fa-trash-can"></i></button></div>
    </div>
  </template>
  <button type="button" class="btn btn-ghost-ad btn-sm" data-repeater-add><i class="fa-solid fa-plus"></i>Add a language pair</button>
</div>
