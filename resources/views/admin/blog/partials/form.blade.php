{{-- Shared post form. Expects $post (unsaved when creating), $categories and $images. --}}
@php
    $editing = $post->exists;
    $tz = config('app.display_timezone', 'UTC');
@endphp
<form method="POST" action="{{ $editing ? route('admin.blog.update', $post) : route('admin.blog.store') }}" class="ad-form" novalidate>
  @csrf
  @if ($editing) @method('PUT') @endif

  <div class="ad-form-section">
    <h3>Post</h3>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'title', 'label' => 'Title', 'col' => 'col-12', 'value' => $post->title, 'attrs' => ['maxlength' => 160, 'required' => 'required']])
      @include('admin.settings.partials.field', ['name' => 'slug', 'label' => 'URL slug', 'value' => $post->slug, 'optional' => true, 'prefix' => '/blog/', 'hint' => 'Left empty, it is made from the title.', 'attrs' => ['maxlength' => 160, 'spellcheck' => 'false', 'autocomplete' => 'off']])
      <div class="col-md-6">
        <label class="form-label" for="f_blog_category_id">Category<span class="opt">optional</span></label>
        <select class="form-select @error('blog_category_id') is-invalid @enderror" id="f_blog_category_id" name="blog_category_id">
          <option value="">No category</option>
          @foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) old('blog_category_id', $post->blog_category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach
        </select>
        @error('blog_category_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      </div>
      @include('admin.partials.content.image-select', ['name' => 'featured_media_id', 'label' => 'Featured image', 'images' => $images, 'selected' => $post->featured_media_id])
      <div class="col-md-6"></div>
      <div class="col-12">
        <label class="form-label" for="f_excerpt">Excerpt<span class="opt">optional</span></label>
        <textarea class="form-control @error('excerpt') is-invalid @enderror" id="f_excerpt" name="excerpt" rows="2" maxlength="500">{{ old('excerpt', $post->excerpt) }}</textarea>
        @error('excerpt')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        <div class="form-text">Shown on the blog list, and used as the meta description when that is empty.</div>
      </div>
      @include('admin.partials.content.rich-text', ['name' => 'body', 'label' => 'Body', 'value' => $post->body, 'rows' => 18])
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Publishing</h3>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="f_status">Status</label>
        <select class="form-select @error('status') is-invalid @enderror" id="f_status" name="status">
          @foreach (App\Enums\ContentStatus::cases() as $s)<option value="{{ $s->value }}" @selected(old('status', $post->status?->value) === $s->value)>{{ $s->label() }}</option>@endforeach
        </select>
        @error('status')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      </div>
      @include('admin.settings.partials.field', ['name' => 'published_at', 'label' => 'Publish date', 'type' => 'datetime-local', 'value' => $post->published_at?->timezone($tz)->format('Y-m-d\TH:i'), 'optional' => true, 'hint' => 'A future date schedules the post. Empty: now, on first publish.'])
    </div>
  </div>

  @include('admin.partials.content.seo-fields', ['item' => $post, 'images' => $images])

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>{{ $editing ? 'Save post' : 'Add post' }}</button>
    <a href="{{ route('admin.blog.index') }}" class="btn btn-ghost-ad">Cancel</a>
  </div>
</form>
