{{-- Per-item SEO metadata. Vars: $item (model using HasSeoMeta), $images --}}
<div class="ad-form-section">
  <h3>Search and social</h3>
  <p>Empty fields fall back to the title, excerpt and featured image.</p>
  <div class="row g-3">
    @include('admin.settings.partials.field', ['name' => 'meta_title', 'label' => 'Meta title', 'col' => 'col-12', 'value' => $item->meta_title, 'optional' => true, 'maxCount' => 60, 'hint' => 'About 50–60 characters shows in full on Google.', 'attrs' => ['maxlength' => 120]])
    <div class="col-12">
      <label class="form-label" for="f_meta_description">Meta description<span class="opt">optional</span><span class="char-count" data-count-for="f_meta_description" data-max="160"></span></label>
      <textarea class="form-control @error('meta_description') is-invalid @enderror" id="f_meta_description" name="meta_description" rows="2" maxlength="320">{{ old('meta_description', $item->meta_description) }}</textarea>
      @error('meta_description')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      <div class="form-text">About 150–160 characters.</div>
    </div>
    @include('admin.settings.partials.field', ['name' => 'canonical_url', 'label' => 'Canonical URL', 'col' => 'col-12', 'type' => 'url', 'value' => $item->canonical_url, 'optional' => true, 'hint' => 'Only when another URL is the main copy of this content. Pages that point elsewhere are left out of the sitemap.', 'attrs' => ['maxlength' => 255, 'placeholder' => $item->exists ? $item->url() : 'https://']])
    @include('admin.settings.partials.field', ['name' => 'og_title', 'label' => 'Social title', 'value' => $item->og_title, 'optional' => true, 'hint' => 'Open Graph title for Facebook, LinkedIn and X.', 'attrs' => ['maxlength' => 120]])
    @include('admin.partials.content.image-select', ['name' => 'og_image_id', 'label' => 'Social image', 'images' => $images, 'selected' => $item->og_image_id, 'hint' => '1200 × 630 px works best.'])
    <div class="col-12">
      <label class="form-label" for="f_og_description">Social description<span class="opt">optional</span></label>
      <textarea class="form-control @error('og_description') is-invalid @enderror" id="f_og_description" name="og_description" rows="2" maxlength="320">{{ old('og_description', $item->og_description) }}</textarea>
      @error('og_description')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">@include('admin.settings.partials.switch', ['name' => 'noindex', 'label' => 'Hide from search engines', 'checked' => $item->noindex, 'hint' => 'Adds “noindex” and leaves it out of sitemap.xml.'])</div>
  </div>
</div>
