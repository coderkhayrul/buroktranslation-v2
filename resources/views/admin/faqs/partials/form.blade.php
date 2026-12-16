{{-- Shared FAQ form. Expects $faq (unsaved when creating) and $categories. --}}
@php $editing = $faq->exists; @endphp
<form method="POST" action="{{ $editing ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}" class="ad-form" novalidate>
  @csrf
  @if ($editing) @method('PUT') @endif

  <div class="ad-form-section">
    <h3>Question</h3>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'question', 'label' => 'Question', 'col' => 'col-12', 'value' => $faq->question, 'attrs' => ['maxlength' => 255, 'required' => 'required']])
      @include('admin.partials.content.rich-text', ['name' => 'answer', 'label' => 'Answer', 'value' => $faq->answer, 'rows' => 6, 'basic' => true])
      <div class="col-md-6">
        <label class="form-label" for="f_faq_category_id">Category<span class="opt">optional</span></label>
        <select class="form-select @error('faq_category_id') is-invalid @enderror" id="f_faq_category_id" name="faq_category_id">
          <option value="">No category</option>
          @foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) old('faq_category_id', $faq->faq_category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach
        </select>
        @error('faq_category_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      </div>
      @include('admin.settings.partials.field', ['name' => 'sort_order', 'label' => 'Sort order', 'type' => 'number', 'value' => $faq->sort_order ?? 0, 'hint' => 'Lower numbers come first within the category.', 'attrs' => ['min' => 0, 'max' => 65535]])
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Visibility</h3>
    <div class="row g-3">
      <div class="col-md-6">@include('admin.settings.partials.switch', ['name' => 'is_published', 'label' => 'Published', 'checked' => $faq->is_published, 'hint' => 'Shown on the FAQ page.', 'class' => 'h-100'])</div>
      <div class="col-md-6">@include('admin.settings.partials.switch', ['name' => 'show_on_homepage', 'label' => 'Show on homepage', 'checked' => $faq->show_on_homepage, 'hint' => 'Also listed in the homepage FAQ section (when published).', 'class' => 'h-100'])</div>
    </div>
  </div>

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>{{ $editing ? 'Save question' : 'Add question' }}</button>
    <a href="{{ route('admin.faqs.index') }}" class="btn btn-ghost-ad">Cancel</a>
  </div>
</form>
