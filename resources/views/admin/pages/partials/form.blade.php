{{-- Shared page form. Expects $page (unsaved when creating) and $images. --}}
@php
    $editing = $page->exists;
    $tz = config('app.display_timezone', 'UTC');
@endphp
<form method="POST" action="{{ $editing ? route('admin.pages.update', $page) : route('admin.pages.store') }}" class="ad-form" novalidate>
  @csrf
  @if ($editing) @method('PUT') @endif

  <div class="ad-form-section">
    <h3>Content</h3>
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label" for="f_type">Type</label>
        <select class="form-select @error('type') is-invalid @enderror" id="f_type" name="type">
          @foreach (App\Enums\CmsPageType::cases() as $t)<option value="{{ $t->value }}" @selected(old('type', $page->type?->value) === $t->value)>{{ $t->label() }}</option>@endforeach
        </select>
        @error('type')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      </div>
      @include('admin.settings.partials.field', ['name' => 'title', 'label' => 'Title', 'col' => 'col-md-8', 'value' => $page->title, 'attrs' => ['maxlength' => 160, 'required' => 'required']])
      @include('admin.settings.partials.field', ['name' => 'slug', 'label' => 'URL slug', 'col' => 'col-md-6', 'value' => $page->slug, 'optional' => true, 'hint' => 'Lowercase letters, numbers and dashes. Left empty, it is made from the title.', 'attrs' => ['maxlength' => 160, 'spellcheck' => 'false', 'autocomplete' => 'off']])
      @include('admin.settings.partials.field', ['name' => 'category', 'label' => 'Topic', 'col' => 'col-md-6', 'value' => $page->category, 'optional' => true, 'hint' => 'Use cases: groups them under a filter on the Use cases page, e.g. Immigration.', 'attrs' => ['maxlength' => 40]])
      @include('admin.partials.content.image-select', ['name' => 'featured_media_id', 'label' => 'Featured image', 'images' => $images, 'selected' => $page->featured_media_id])
      <div class="col-12">
        <label class="form-label" for="f_excerpt">Summary<span class="opt">optional</span></label>
        <textarea class="form-control @error('excerpt') is-invalid @enderror" id="f_excerpt" name="excerpt" rows="2" maxlength="500">{{ old('excerpt', $page->excerpt) }}</textarea>
        @error('excerpt')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        <div class="form-text">Shown on listing cards, and used as the meta description when that is empty.</div>
      </div>
      @include('admin.partials.content.rich-text', ['name' => 'body', 'label' => 'Body', 'value' => $page->body])
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Publishing</h3>
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label" for="f_status">Status</label>
        <select class="form-select @error('status') is-invalid @enderror" id="f_status" name="status">
          @foreach (App\Enums\ContentStatus::cases() as $s)<option value="{{ $s->value }}" @selected(old('status', $page->status?->value) === $s->value)>{{ $s->label() }}</option>@endforeach
        </select>
        @error('status')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      </div>
      @include('admin.settings.partials.field', ['name' => 'published_at', 'label' => 'Publish date', 'col' => 'col-md-4', 'type' => 'datetime-local', 'value' => $page->published_at?->timezone($tz)->format('Y-m-d\TH:i'), 'optional' => true, 'hint' => 'A future date schedules it. Empty: now, on first publish.'])
      @include('admin.settings.partials.field', ['name' => 'sort_order', 'label' => 'Sort order', 'col' => 'col-md-4', 'type' => 'number', 'value' => $page->sort_order ?? 0, 'attrs' => ['min' => 0, 'max' => 65535, 'step' => 1]])
    </div>
  </div>

  @include('admin.partials.content.seo-fields', ['item' => $page, 'images' => $images])

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>{{ $editing ? 'Save' : 'Add '.Str::lower($page->type->label()) }}</button>
    <a href="{{ route('admin.pages.index', ['type' => $page->type->value]) }}" class="btn btn-ghost-ad">Cancel</a>
  </div>
</form>
