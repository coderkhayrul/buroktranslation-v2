@extends('layouts.admin')

@section('title', 'SEO')

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Sitemap and robots.txt',
      'sub' => 'Default titles, descriptions and the site-wide robots meta tag are in Settings → Tracking & SEO.',
      'crumbs' => ['Content' => null, 'SEO' => null],
  ])

  <div class="row g-3">
    <div class="col-lg-6">
      <section class="ad-card h-auto" aria-labelledby="seoRobots">
        <div class="ad-card-head p-0 mb-1">
          <h2 id="seoRobots">robots.txt</h2>
          <a href="{{ url('/robots.txt') }}" target="_blank" rel="noopener" class="btn btn-ghost-ad btn-sm"><i class="fa-solid fa-arrow-up-right-from-square"></i>Open</a>
        </div>
        <p class="ad-card-sub mb-3">One directive per line. Leave empty to use the default, which keeps the admin, account and linguist areas out of search. A Sitemap line is added automatically.</p>
        <form method="POST" action="{{ route('admin.seo.update') }}" class="ad-form" novalidate>
          @csrf
          @method('PUT')
          <label class="form-label visually-hidden" for="f_robots_txt">robots.txt directives</label>
          <textarea class="form-control font-monospace @error('robots_txt') is-invalid @enderror" id="f_robots_txt" name="robots_txt" rows="10" maxlength="5000" spellcheck="false" placeholder="User-agent: *&#10;Disallow: /admin">{{ old('robots_txt', $robotsTxt) }}</textarea>
          @error('robots_txt')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
          <div class="ad-form-actions">
            <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Save robots.txt</button>
          </div>
        </form>
        <h3 class="h6 mt-4">Served now</h3>
        <pre class="log-props mb-0"><code>{{ $preview }}</code></pre>
      </section>
    </div>

    <div class="col-lg-6">
      <section class="ad-card ad-card-flush" aria-labelledby="seoSitemap">
        <div class="ad-card-head pad">
          <div>
            <h2 id="seoSitemap">sitemap.xml</h2>
            <p class="ad-card-sub">{{ count($entries) }} URLs. Published, indexable pages and posts are added automatically; noindex items and items with a canonical URL elsewhere are left out.</p>
          </div>
          <a href="{{ url('/sitemap.xml') }}" target="_blank" rel="noopener" class="btn btn-ghost-ad btn-sm"><i class="fa-solid fa-arrow-up-right-from-square"></i>Open</a>
        </div>
        <div class="table-responsive-ad">
          <table class="ad-table no-check">
            <thead><tr><th scope="col">URL</th><th scope="col">Priority</th></tr></thead>
            <tbody>
              @foreach ($entries as $entry)
              <tr><td class="cell-inline text-break"><code class="log-event">{{ $entry['loc'] }}</code></td><td class="cell-inline">{{ $entry['priority'] }}</td></tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </div>
@endsection
