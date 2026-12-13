{{-- Shared document type form. Expects $documentType (unsaved when creating). --}}
@php
    $editing = $documentType->exists;
    $icon = old('icon', $documentType->icon ?: 'fa-file-lines');
@endphp
<form method="POST" action="{{ $editing ? route('admin.document-types.update', $documentType) : route('admin.document-types.store') }}" class="ad-form" novalidate>
  @csrf
  @if ($editing) @method('PUT') @endif

  <div class="ad-form-section">
    <h3>Document</h3>
    <p>How it appears in the order form and on the "By document" page.</p>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'name', 'label' => 'Name', 'value' => $documentType->name, 'attrs' => ['maxlength' => 100, 'required' => 'required', 'placeholder' => 'Birth certificate']])
      @include('admin.settings.partials.field', ['name' => 'slug', 'label' => 'Web address', 'value' => $documentType->slug, 'optional' => true, 'prefix' => '/', 'hint' => 'Leave blank to make it from the name.', 'attrs' => ['maxlength' => 120, 'spellcheck' => 'false', 'placeholder' => 'birth-certificate']])
      <div class="col-md-6">
        <label class="form-label" for="f_category">Category</label>
        <select class="form-select @error('category') is-invalid @enderror" id="f_category" name="category" required>
          @foreach (App\Enums\DocumentCategory::cases() as $category)
            <option value="{{ $category->value }}" @selected(old('category', $documentType->category?->value ?? $documentType->category) === $category->value)>{{ $category->label() }}</option>
          @endforeach
        </select>
        @error('category')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      </div>
      <div class="col-md-6">
        <label class="form-label" for="f_default_service_type">Default service</label>
        <select class="form-select @error('default_service_type') is-invalid @enderror" id="f_default_service_type" name="default_service_type" required>
          @foreach (App\Enums\ServiceType::cases() as $service)
            <option value="{{ $service->value }}" @selected(old('default_service_type', $documentType->default_service_type?->value ?? $documentType->default_service_type) === $service->value)>{{ $service->label() }}</option>
          @endforeach
        </select>
        @error('default_service_type')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        <div class="form-text">Picked first when a customer starts an order from this document.</div>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="f_icon">Icon</label>
        <div class="input-group has-validation">
          <span class="input-group-text" aria-hidden="true"><i class="fa-solid {{ preg_match('/^fa-[a-z0-9-]+$/', $icon) ? $icon : 'fa-file-lines' }}" data-icon-preview></i></span>
          <input type="text" class="form-control @error('icon') is-invalid @enderror" id="f_icon" name="icon" value="{{ $icon }}" maxlength="40" spellcheck="false" autocomplete="off" data-icon-input>
          @error('icon')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="form-text">A Font Awesome solid icon name, like fa-passport or fa-scroll.</div>
      </div>
      @include('admin.settings.partials.field', ['name' => 'sort_order', 'label' => 'Sort order', 'type' => 'number', 'value' => $documentType->sort_order ?? 0, 'hint' => 'Lower numbers come first within the category.', 'attrs' => ['min' => 0, 'max' => 65535, 'step' => 1]])
      @include('admin.settings.partials.field', ['name' => 'description', 'label' => 'Short description', 'col' => 'col-12', 'value' => $documentType->description, 'optional' => true, 'hint' => 'One line, e.g. what it is usually needed for.', 'attrs' => ['maxlength' => 255, 'placeholder' => 'USCIS, passports, school enrollment']])
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Visibility</h3>
    <div class="row g-3">
      <div class="col-md-6">@include('admin.settings.partials.switch', ['name' => 'is_active', 'label' => 'Active', 'checked' => $documentType->is_active, 'hint' => 'Customers can choose it when ordering.', 'class' => 'h-100'])</div>
      <div class="col-md-6">@include('admin.settings.partials.switch', ['name' => 'is_featured', 'label' => 'Featured', 'checked' => $documentType->is_featured, 'hint' => 'Marked as featured wherever the site highlights common documents.', 'class' => 'h-100'])</div>
    </div>
  </div>

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>{{ $editing ? 'Save document type' : 'Add document type' }}</button>
    <a href="{{ route('admin.document-types.index') }}" class="btn btn-ghost-ad">Cancel</a>
  </div>
</form>
