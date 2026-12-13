{{-- Shared language form. Expects $language (unsaved when creating). --}}
@php $editing = $language->exists; @endphp
<form method="POST" action="{{ $editing ? route('admin.languages.update', $language) : route('admin.languages.store') }}" class="ad-form" novalidate>
  @csrf
  @if ($editing) @method('PUT') @endif

  <div class="ad-form-section">
    <h3>Language</h3>
    <p>How it appears in the order form and on the Languages page.</p>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'name_en', 'label' => 'English name', 'value' => $language->name_en, 'attrs' => ['maxlength' => 80, 'required' => 'required', 'placeholder' => 'Spanish']])
      @include('admin.settings.partials.field', ['name' => 'name_native', 'label' => 'Native name', 'value' => $language->name_native, 'attrs' => ['maxlength' => 80, 'required' => 'required', 'placeholder' => 'Español', 'dir' => 'auto']])
      @include('admin.settings.partials.field', ['name' => 'code', 'label' => 'Language code', 'value' => $language->code, 'hint' => 'ISO / BCP 47 code: es, pt-BR, zh-Hans, es-419.', 'attrs' => ['maxlength' => 16, 'required' => 'required', 'spellcheck' => 'false', 'autocomplete' => 'off']])
      @include('admin.settings.partials.field', ['name' => 'sort_order', 'label' => 'Sort order', 'type' => 'number', 'value' => $language->sort_order ?? 0, 'hint' => 'Lower numbers come first. Equal numbers sort by name.', 'attrs' => ['min' => 0, 'max' => 65535, 'step' => 1]])
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Visibility</h3>
    <div class="row g-3">
      <div class="col-md-6">@include('admin.settings.partials.switch', ['name' => 'is_active', 'label' => 'Active', 'checked' => $language->is_active, 'hint' => 'Customers can choose it when ordering.', 'class' => 'h-100'])</div>
      <div class="col-md-6">@include('admin.settings.partials.switch', ['name' => 'is_popular', 'label' => 'Popular', 'checked' => $language->is_popular, 'hint' => 'Shown with a Popular label on the site.', 'class' => 'h-100'])</div>
    </div>
  </div>

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>{{ $editing ? 'Save language' : 'Add language' }}</button>
    <a href="{{ route('admin.languages.index') }}" class="btn btn-ghost-ad">Cancel</a>
  </div>
</form>
