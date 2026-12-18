@extends('layouts.frontend')

@php
    // "80+ languages": the active language count, rounded down to tens.
    $langLabel = $languageCount >= 10 ? intdiv($languageCount, 10) * 10 : $languageCount;
    $stars = function (float $value): string {
        $html = '';
        for ($i = 1; $i <= 5; $i++) {
            $html .= $value >= $i ? '<i class="fa-solid fa-star"></i>' : ($value >= $i - 0.5 ? '<i class="fa-solid fa-star-half-stroke"></i>' : '<i class="fa-regular fa-star"></i>');
        }

        return $html;
    };
    // Hero links from Settings -> Homepage: site paths become full URLs; #anchors and https:// links stay as they are.
    $heroUrl = fn (string $link): string => str_starts_with($link, '/') ? url($link) : $link;
    $defaultFrom = $languages->firstWhere('name_en', 'Spanish')?->name_en;
    $defaultTo = $languages->firstWhere('name_en', 'English')?->name_en;
@endphp

@if ($faqSchema)
@push('schema')
  <script type="application/ld+json">{!! $faqSchema !!}</script>
@endpush
@endif

@section('content')

<!-- =========================================================
     HERO
========================================================== -->
<section class="hero" id="home">
  <div class="hero-bg" aria-hidden="true"></div>
  <div class="container position-relative">
    <div class="row align-items-center gy-5">

      <div class="col-lg-6">
        <div class="hero-copy">
          @if ($hero['badge'])
          <span class="hero-badge" data-hero="1"><i class="fa-solid fa-circle-check"></i>{{ $hero['badge'] }}</span>
          @endif
          @if ($hero['rating_enabled'] && $rating['count'] > 0)
          <div class="hero-rating" data-hero="1">
            <div class="avatar-stack">
              <img src="https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=80&h=80&fit=crop" alt="Customer portrait 1">
              <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=80&h=80&fit=crop" alt="Customer portrait 2">
              <img src="https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=80&h=80&fit=crop" alt="Customer portrait 3">
            </div>
            <div>
              <div class="stars" aria-hidden="true">{!! $stars($rating['average']) !!}</div>
              <small><strong>{{ number_format($rating['average'], 1) }}</strong> from {{ number_format($rating['count']) }} {{ $rating['count'] === 1 ? Str::singular($hero['rating_label']) : $hero['rating_label'] }}</small>
            </div>
          </div>
          @endif

          <h1 class="hero-title" data-hero="2">{{ $hero['title_before'] }}@if ($hero['highlight'])<span class="hero-hl">{{ $hero['highlight'] }}</span>{{ $hero['title_after'] }}@endif</h1>
          <p class="hero-lead" data-hero="3">{{ $hero['lead'] }}</p>

          <div class="hero-cta" data-hero="4">
            <a href="{{ $heroUrl($hero['primary']['url']) }}" class="btn btn-brand btn-lg">{{ $hero['primary']['label'] }}</a>
            @if ($hero['secondary'])
            <a href="{{ $heroUrl($hero['secondary']['url']) }}" class="btn btn-outline-ink btn-lg"><i class="fa-solid fa-calculator"></i>{{ $hero['secondary']['label'] }}</a>
            @endif
          </div>

          @if ($hero['points'] !== [])
          <ul class="hero-points list-unstyled" data-hero="5">
            @foreach ($hero['points'] as $point)
            <li><i class="fa-solid fa-circle-check"></i>{{ $point }}</li>
            @endforeach
          </ul>
          @endif

          <!-- Quick actions (app-style, mobile only) -->
          <div class="quick-actions d-md-none" data-hero="5">
            <a href="#services" class="qa-item"><span class="qa-icon"><i class="fa-solid fa-stamp"></i></span>Certified</a>
            <a href="#services" class="qa-item"><span class="qa-icon"><i class="fa-solid fa-file-pen"></i></span>Standard</a>
            <a href="#documents" class="qa-item"><span class="qa-icon"><i class="fa-solid fa-folder-open"></i></span>Documents</a>
            <a href="{{ route('track') }}" class="qa-item"><span class="qa-icon"><i class="fa-solid fa-truck-fast"></i></span>Track order</a>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        @if ($hero['image'])
        <!-- Hero image (Settings -> Homepage) -->
        <figure class="hero-media" data-hero="3">
          <img src="{{ $hero['image'] }}" alt="{{ $hero['image_alt'] }}" width="540" height="405" fetchpriority="high">
        </figure>
        @else
        <!-- Animated translation visual -->
        <div class="doc-stage" aria-hidden="true">
          <div class="doc doc-source">
            <div class="doc-head">
              <span class="doc-flag" id="srcLangCode">ES</span>
              <span class="doc-title" id="srcTitle">Acta de Nacimiento</span>
            </div>
            <div class="doc-lines">
              <span style="width:88%"></span><span style="width:72%"></span><span style="width:80%"></span><span style="width:54%"></span>
              <span style="width:90%"></span><span style="width:66%"></span>
            </div>
          </div>

          <div class="doc doc-target">
            <div class="doc-head">
              <span class="doc-flag doc-flag-en">EN</span>
              <span class="doc-title">Birth Certificate</span>
            </div>
            <dl class="doc-fields">
              <div><dt>Full name</dt><dd>Maria Elena Torres</dd></div>
              <div><dt>Date of birth</dt><dd>14 March 1996</dd></div>
              <div><dt>Place of birth</dt><dd id="docPlace">Guadalajara, Mexico</dd></div>
            </dl>
            <div class="doc-lines doc-lines-fill">
              <span style="width:94%"></span><span style="width:78%"></span><span style="width:86%"></span>
            </div>
            <div class="doc-sign">
              <svg viewBox="0 0 120 40" width="110" height="36"><path class="sig-path" d="M4 28c8-14 14-20 18-14s-6 16 2 14 10-18 16-16-2 16 6 14 8-12 14-10 0 10 8 8 12-8 18-8 10 4 16 2" fill="none" stroke="#0E2A1F" stroke-width="2" stroke-linecap="round"/></svg>
              <small>Certified translator, ATA member</small>
            </div>

            <div class="stamp">
              <svg viewBox="0 0 120 120" width="112" height="112">
                <defs><path id="stampCircle" d="M60,60 m-44,0 a44,44 0 1,1 88,0 a44,44 0 1,1 -88,0"/></defs>
                <circle cx="60" cy="60" r="56" fill="none" stroke="#1C995E" stroke-width="3"/>
                <circle cx="60" cy="60" r="34" fill="none" stroke="#1C995E" stroke-width="1.5"/>
                <text font-size="11" font-weight="700" letter-spacing="2.6" fill="#1C995E"><textPath href="#stampCircle">CERTIFIED TRANSLATION • BUROK •</textPath></text>
                <path d="M47 61l9 9 17-19" fill="none" stroke="#1C995E" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </div>
          </div>

          <div class="float-chip chip-pair"><i class="fa-solid fa-language"></i><span id="pairText">Spanish to English</span></div>
          <div class="float-chip chip-time"><i class="fa-regular fa-clock"></i><span>Delivered in <strong>24h</strong></span></div>
        </div>
        @endif
      </div>

    </div>

    <!-- Trust badges -->
    <div class="row trust-row trust-scroll g-3">
      @foreach ($hero['trust'] as $badge)
      <div class="col-6 col-md-3"><div class="trust-item"><i class="fa-solid {{ $badge['icon'] }}"></i><span><strong>{{ $badge['title'] }}</strong>{{ $badge['text'] }}</span></div></div>
      @endforeach
    </div>
  </div>
</section>

<!-- =========================================================
     CLIENT LOGOS (marquee)
========================================================== -->
<section class="logos">
  <div class="container">
    <p class="logos-title text-center">Trusted by law firms, universities and relocation teams</p>
  </div>
  <div class="marquee" aria-label="Client logos">
    <div class="marquee-track">
      <span class="logo-item"><i class="fa-solid fa-scale-balanced"></i>Meridian Law</span>
      <span class="logo-item"><i class="fa-solid fa-building-columns"></i>Northgate University</span>
      <span class="logo-item"><i class="fa-solid fa-plane-departure"></i>Atlas Relocation</span>
      <span class="logo-item"><i class="fa-solid fa-heart-pulse"></i>Harbor Health</span>
      <span class="logo-item"><i class="fa-solid fa-leaf"></i>Verde Capital</span>
      <span class="logo-item"><i class="fa-solid fa-passport"></i>Summit Visa Partners</span>
      <span class="logo-item"><i class="fa-solid fa-globe"></i>Bluewater Global</span>
      <!-- duplicated for seamless loop -->
      <span class="logo-item" aria-hidden="true"><i class="fa-solid fa-scale-balanced"></i>Meridian Law</span>
      <span class="logo-item" aria-hidden="true"><i class="fa-solid fa-building-columns"></i>Northgate University</span>
      <span class="logo-item" aria-hidden="true"><i class="fa-solid fa-plane-departure"></i>Atlas Relocation</span>
      <span class="logo-item" aria-hidden="true"><i class="fa-solid fa-heart-pulse"></i>Harbor Health</span>
      <span class="logo-item" aria-hidden="true"><i class="fa-solid fa-leaf"></i>Verde Capital</span>
      <span class="logo-item" aria-hidden="true"><i class="fa-solid fa-passport"></i>Summit Visa Partners</span>
      <span class="logo-item" aria-hidden="true"><i class="fa-solid fa-globe"></i>Bluewater Global</span>
    </div>
  </div>
</section>

<!-- =========================================================
     SERVICES
========================================================== -->
<section class="section services" id="services">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8 text-center">
        <div class="section-head">
          <h2>Two ways to translate, one standard of quality</h2>
          <p>Pick certified when an office needs to accept it. Pick standard when you need to read it, edit it or publish it.</p>
        </div>
      </div>
    </div>

    <div class="row g-4" id="pricing">
      <div class="col-md-6 reveal">
        <div class="service-card service-card-featured">
          <div class="service-top">
            <div class="service-icon"><i class="fa-solid fa-stamp"></i></div>
            <span class="badge-soft">Most requested</span>
          </div>
          <h3>Certified translation</h3>
          <p class="service-desc">Word-for-word translation with a signed certificate of accuracy. Made for immigration, courts, universities and government offices.</p>
          <div class="service-price"><span class="amount">{{ $pricing['certified'] }}</span><span class="unit">per page</span></div>
          <ul class="check-list list-unstyled">
            <li><i class="fa-solid fa-check"></i>Signed and stamped PDF certificate</li>
            <li><i class="fa-solid fa-check"></i>Accepted by USCIS, guaranteed</li>
            <li><i class="fa-solid fa-check"></i>Delivered in 24 hours for up to 3 pages</li>
            <li><i class="fa-solid fa-check"></i>Optional notarization ({{ $pricing['notarization'] }}), apostille ({{ $pricing['apostille'] }}) and printed copies</li>
          </ul>
          <div class="service-actions">
            <a href="{{ route('order', ['service' => 'certified']) }}" class="btn btn-brand">Order certified</a>
            <a href="{{ url('/certified') }}#sample" class="link-arrow">See sample certificate</a>
          </div>
        </div>
      </div>

      <div class="col-md-6 reveal">
        <div class="service-card">
          <div class="service-top">
            <div class="service-icon"><i class="fa-solid fa-file-pen"></i></div>
            <span class="badge-soft badge-soft-ink">Editable files</span>
          </div>
          <h3>Standard translation</h3>
          <p class="service-desc">Natural, human translation for reading and publishing. You receive an editable Word file that keeps your original layout.</p>
          <div class="service-price"><span class="amount">{{ $pricing['standard'] }}</span><span class="unit">per word</span></div>
          <ul class="check-list list-unstyled">
            <li><i class="fa-solid fa-check"></i>Editable DOCX that keeps your formatting</li>
            <li><i class="fa-solid fa-check"></i>Native-speaking, subject-matter translators</li>
            <li><i class="fa-solid fa-check"></i>Unlimited free revisions</li>
            <li><i class="fa-solid fa-check"></i>Optional desktop publishing and rush delivery (+{{ $pricing['rush_percent'] }}%)</li>
          </ul>
          <div class="service-actions">
            <a href="{{ route('order', ['service' => 'standard']) }}" class="btn btn-outline-ink">Order standard</a>
            <a href="{{ url('/standard') }}#compare" class="link-arrow">Compare both services</a>
          </div>
        </div>
      </div>
    </div>

    @feature('business_accounts') {{-- switched off: config/features.php --}}
    <!-- Business banner -->
    <div class="business-banner reveal">
      <div class="row align-items-center g-0">
        <div class="col-md-5">
          <div class="business-img">
            <img src="https://images.unsplash.com/photo-1600880292203-757bb62b4baf?w=900&h=640&fit=crop" alt="Business team reviewing documents">
          </div>
        </div>
        <div class="col-md-7">
          <div class="business-body">
            <h3>Translating for a team or a client list?</h3>
            <p>Business accounts get one monthly invoice, shared order history, volume pricing and a dedicated project manager.</p>
            <ul class="inline-list list-unstyled">
              <li><i class="fa-solid fa-users"></i>Unlimited team seats</li>
              <li><i class="fa-solid fa-file-invoice-dollar"></i>Net-30 invoicing</li>
              <li><i class="fa-solid fa-code"></i>Translation API</li>
            </ul>
            <a href="{{ url('/contact') }}?topic=business" class="btn btn-light-brand">Talk to our business team</a>
          </div>
        </div>
      </div>
    </div>
    @endfeature
  </div>
</section>

<!-- =========================================================
     HOW IT WORKS
========================================================== -->
@php
    // Step copy lives here; prices and the rush surcharge come from Settings -> Pricing, and blank values simply drop out.
    $hiwPrice = filled($pricing['certified'] ?? null) ? $pricing['certified'] : null;
    $hiwRush = (int) ($pricing['rush_percent'] ?? 0);
    $hiwSteps = [
        [
            'icon' => 'fa-cloud-arrow-up', 'tag' => 'About 2 minutes',
            'title' => 'Upload & get your price',
            'text' => 'Send a scan or a clear phone photo, pick the languages and see the price before you pay.',
            'points' => array_values(array_filter([
                'PDF, Word, JPG or PNG, even a phone photo',
                $hiwPrice ? 'Certified translation from '.$hiwPrice.' per page' : null,
                'Pay securely by card, PayPal or bank transfer',
            ])),
        ],
        [
            'icon' => 'fa-user-pen', 'tag' => 'Native linguist',
            'title' => 'Human translation',
            'text' => 'A native-speaking professional, tested in legal and official terminology, translates every word.',
            'points' => [
                'Certified or standard translation, your choice',
                'No machine translation in your final copy',
                'NDAs signed by every linguist',
            ],
        ],
        [
            'icon' => 'fa-list-check', 'tag' => '2-step check',
            'title' => 'Quality check & formatting',
            'text' => 'A second linguist checks every name, date and number, and the layout is matched to your original.',
            'points' => [
                'Independent review by a second linguist',
                'Stamps, seals and signatures labelled',
                'Formatted to mirror the source document',
            ],
        ],
        [
            'icon' => 'fa-file-arrow-down', 'tag' => $hiwRush > 0 ? '24h, or 12h rush' : 'Within 24 hours',
            'title' => 'Fast delivery & download',
            'text' => 'Your signed PDF arrives by email, ready to upload. Printed and notarized copies ship the same day.',
            'points' => array_values(array_filter([
                'Signed certificate of accuracy included',
                $hiwRush > 0 ? 'Rush delivery in 12 hours (+'.$hiwRush.'%)' : null,
                'Free revisions if anything needs changing',
            ])),
        ],
    ];
@endphp
<section class="section how bg-mint" id="how-it-works">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8 text-center">
        <div class="section-head">
          <span class="hiw-eyebrow"><i class="fa-solid fa-route"></i>How it works</span>
          <h2>From upload to certified copy in four simple steps</h2>
          <p>No account forms, no phone calls. Most orders take under two minutes to place.</p>
        </div>
      </div>
    </div>

    <div class="hiw" id="steps">
      <div class="hiw-track" role="tablist" aria-label="How it works steps">
        <div class="hiw-line" aria-hidden="true"><span></span></div>
        @foreach ($hiwSteps as $i => $step)
        <button type="button" class="hiw-step{{ $i === 0 ? ' is-active' : '' }}" role="tab" id="hiwTab{{ $i }}" aria-controls="hiwPanel{{ $i }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" tabindex="{{ $i === 0 ? '0' : '-1' }}" data-step="{{ $i }}">
          <span class="hiw-num"><span>{{ $i + 1 }}</span><i class="fa-solid {{ $step['icon'] }}" aria-hidden="true"></i></span>
          <span class="hiw-body">
            <span class="hiw-tag">{{ $step['tag'] }}</span>
            <span class="hiw-title">{{ $step['title'] }}</span>
            <span class="hiw-text">{{ $step['text'] }}</span>
          </span>
        </button>
        @endforeach
      </div>

      <div class="hiw-panel">
        <div class="row g-0">
          <div class="col-lg-7">
            <div class="hiw-detail">
              @foreach ($hiwSteps as $i => $step)
              <div class="hiw-pane{{ $i === 0 ? ' is-active' : '' }}" role="tabpanel" id="hiwPanel{{ $i }}" aria-labelledby="hiwTab{{ $i }}" @if ($i !== 0) hidden @endif>
                <span class="hiw-pane-step">Step {{ $i + 1 }} of {{ count($hiwSteps) }}</span>
                <h3><i class="fa-solid {{ $step['icon'] }}" aria-hidden="true"></i>{{ $step['title'] }}</h3>
                <p>{{ $step['text'] }}</p>
                @if ($step['points'] !== [])
                <ul class="hiw-points">
                  @foreach ($step['points'] as $point)
                  <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i>{{ $point }}</li>
                  @endforeach
                </ul>
                @endif
              </div>
              @endforeach
              <div class="hiw-nav">
                <button type="button" class="hiw-arrow" data-dir="-1" aria-label="Previous step" disabled><i class="fa-solid fa-arrow-left"></i></button>
                <div class="hiw-dots" aria-hidden="true">
                  @foreach ($hiwSteps as $i => $step)<span class="{{ $i === 0 ? 'is-active' : '' }}"></span>@endforeach
                </div>
                <button type="button" class="hiw-arrow" data-dir="1" aria-label="Next step"><i class="fa-solid fa-arrow-right"></i></button>
              </div>
            </div>
          </div>
          <div class="col-lg-5">
            <aside class="hiw-summary" aria-label="Order summary">
              <h4>Your order at a glance</h4>
              <ul class="hiw-milestones">
                <li><span class="hiw-ms-dot"></span><div><strong>Order placed</strong><small>About 2 minutes online</small></div></li>
                <li><span class="hiw-ms-dot"></span><div><strong>Translated & checked</strong><small>Native linguist, then a second review</small></div></li>
                <li><span class="hiw-ms-dot"></span><div><strong>Delivered by email</strong><small>Within 24 hours{{ $hiwRush > 0 ? ', or 12 hours with rush' : '' }}</small></div></li>
              </ul>
              <div class="hiw-secure">
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                <div><strong>Secure &amp; confidential</strong><small>256-bit encryption, NDAs on every linguist, deletion on request.</small></div>
              </div>
              <div class="hiw-cta">
                <a href="{{ route('order') }}" class="btn btn-brand btn-lg">Start your order<i class="fa-solid fa-arrow-right ms-2"></i></a>
                <a href="#quote" class="hiw-quote-link">or get an instant quote{{ $hiwPrice ? ' · from '.$hiwPrice.'/page' : '' }}</a>
              </div>
            </aside>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     LANGUAGES
========================================================== -->
<section class="section languages" id="languages">
  <div class="container">
    <div class="row align-items-end g-4 mb-4">
      <div class="col-lg-6">
        <div class="section-head text-start mb-0">
          <h2>{{ $langLabel }}+ languages, translated by native speakers</h2>
          <p>Every linguist translates into their own native language and is tested in legal and official terminology.</p>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="lang-search">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="search" id="langSearch" class="form-control" placeholder="Find your language, e.g. Portuguese" aria-label="Search languages">
        </div>
      </div>
    </div>

    {{-- Popular languages first; the rest are rendered hidden so the live search can find any of them. --}}
    <div class="row g-3" id="langGrid">
      @foreach ($popularLanguages as $language)
      <div class="col-6 col-md-4 col-lg-3 lang-col"><a href="{{ route('order', ['from' => $language->name_en]) }}" class="lang-chip"><span class="native" lang="{{ $language->code }}" dir="auto">{{ $language->name_native }}</span><span class="en">{{ $language->name_en }}</span></a></div>
      @endforeach
      @foreach ($languages->where('is_popular', false) as $language)
      <div class="col-6 col-md-4 col-lg-3 lang-col d-none" data-lang-extra><a href="{{ route('order', ['from' => $language->name_en]) }}" class="lang-chip"><span class="native" lang="{{ $language->code }}" dir="auto">{{ $language->name_native }}</span><span class="en">{{ $language->name_en }}</span></a></div>
      @endforeach
    </div>
    <p class="lang-empty text-center" id="langEmpty">We didn't find that language here. <a href="{{ url('/contact') }}">Ask us</a>, we likely translate it.</p>

    <div class="text-center mt-4">
      <a href="{{ url('/languages') }}" class="btn btn-outline-ink">See all {{ $langLabel }}+ languages</a>
    </div>
  </div>
</section>

<!-- =========================================================
     DOCUMENTS
========================================================== -->
<section class="section documents bg-ink" id="documents">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-center">
      <div class="col-lg-5">
        <div class="section-head text-start mb-0">
          <h2>Whatever the paper says, we translate it</h2>
          <p>We handle stamps, seals, handwritten notes and margin text, and we mirror the layout of your original so officials can compare them line by line.</p>
          <a href="{{ url('/documents') }}" class="btn btn-brand mt-2">Browse all document types</a>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="row g-3">
          @foreach ($documentTypes as $type)
          <div class="col-6"><a href="{{ url('/documents') }}?{{ http_build_query(['q' => $type->name]) }}" class="doc-link"><i class="fa-solid {{ $type->icon }}"></i>{{ $type->name }}</a></div>
          @endforeach
        </div>
      </div>
    </div>
  </div>
</section>

@if ($useCases->isNotEmpty())
<!-- =========================================================
     USE CASES (tabs)
========================================================== -->
<section class="section use-cases" id="use-cases">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7 text-center">
        <div class="section-head">
          <h2>Built for the office you're submitting to</h2>
          <p>Each office has its own rules. We format every translation to meet them.</p>
        </div>
      </div>
    </div>

    <ul class="nav case-tabs justify-content-center" role="tablist">
      @foreach ($useCases as $case)
      <li class="nav-item" role="presentation"><button class="nav-link @if ($loop->first) active @endif" id="{{ $case['id'] }}-tab" data-bs-toggle="tab" data-bs-target="#{{ $case['id'] }}" type="button" role="tab" aria-controls="{{ $case['id'] }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"><i class="fa-solid {{ $case['icon'] }}"></i>{{ $case['tab'] }}</button></li>
      @endforeach
    </ul>

    <div class="tab-content case-content">
      @foreach ($useCases as $case)
      <div class="tab-pane fade @if ($loop->first) show active @endif" id="{{ $case['id'] }}" role="tabpanel" aria-labelledby="{{ $case['id'] }}-tab">
        <div class="row g-4 g-lg-5 align-items-center">
          <div class="col-md-6"><div class="case-img">@if ($case['image'])<img src="{{ $case['image'] }}" alt="{{ $case['image_alt'] }}" loading="lazy">@endif</div></div>
          <div class="col-md-6">
            <h3>{{ $case['heading'] }}</h3>
            @if ($case['summary'])<p>{{ $case['summary'] }}</p>@endif
            @if ($case['points'])
            <ul class="check-list list-unstyled">
              @foreach ($case['points'] as $point)<li><i class="fa-solid fa-check"></i>{{ $point }}</li>@endforeach
            </ul>
            @endif
            @if ($case['order_url'])
            <a href="{{ $case['order_url'] }}" class="btn btn-brand">Translate for {{ Str::lower($case['tab']) }}</a>
            @else
            <a href="{{ $case['url'] }}" class="btn btn-brand">Learn more</a>
            @endif
          </div>
        </div>
      </div>
      @endforeach
    </div>
  </div>
</section>
@endif

<!-- =========================================================
     STATS
========================================================== -->
<section class="stats">
  <div class="container">
    <div class="stats-box">
      <div class="row g-4 text-center">
        @foreach ($stats as $stat)
        <div class="col-6 col-md-3"><div class="stat"><span class="stat-num"><span class="counter" data-target="{{ $stat['value'] }}">0</span>{{ $stat['suffix'] }}</span><span class="stat-label">{{ $stat['label'] }}</span></div></div>
        @endforeach
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     WHY CHOOSE US
========================================================== -->
<section class="section why" id="why">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-center">
      <div class="col-lg-5 order-2 order-lg-2">
        <div class="why-visual">
          <img src="https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=800&h=960&fit=crop" alt="Professional translator at work">
          <div class="why-card">
            <div class="why-card-icon"><i class="fa-solid fa-user-check"></i></div>
            <div>
              <strong>Two linguists per order</strong>
              <small>One translates, one proofreads</small>
            </div>
          </div>
        </div>
      </div>
      <div class="col-lg-7 order-1 order-lg-1">
        <div class="section-head text-start">
          <h2>Why people choose Burok for papers that matter</h2>
          <p>An error in a name or a date can delay a visa by months. Our process is built so that doesn't happen.</p>
        </div>
        <div class="row g-4">
          <div class="col-sm-6">
            <div class="feature">
              <div class="feature-icon"><i class="fa-solid fa-medal"></i></div>
              <div class="feature-text"><h5>Professional quality</h5><p>Only certified human translators. No machine output, ever.</p></div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="feature">
              <div class="feature-icon"><i class="fa-solid fa-bolt"></i></div>
              <div class="feature-text"><h5>Fast turnaround</h5><p>24 hours for most documents, or 12 hours with rush delivery.</p></div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="feature">
              <div class="feature-icon"><i class="fa-solid fa-tags"></i></div>
              <div class="feature-text"><h5>Clear pricing</h5><p>A flat price per page. The quote you see is the price you pay.</p></div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="feature">
              <div class="feature-icon"><i class="fa-solid fa-user-shield"></i></div>
              <div class="feature-text"><h5>Secure &amp; confidential</h5><p>256-bit encryption, NDAs on every linguist, deletion on request.</p></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

@if ($reviews->isNotEmpty())
<!-- =========================================================
     TESTIMONIALS
========================================================== -->
<section class="section reviews bg-mint" id="reviews">
  <div class="container">
    <div class="row align-items-end g-4 mb-4">
      <div class="col-lg-7">
        <div class="section-head text-start mb-0">
          <h2>{{ number_format($rating['count']) }} {{ Str::plural('customer', $rating['count']) }} rated us {{ number_format($rating['average'], 1) }} out of 5</h2>
          <p>Real reviews from people who submitted our translations to immigration offices, universities and courts.</p>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="review-controls">
          <div class="review-sources">
            <span><i class="fa-solid fa-star"></i>{{ number_format($rating['average'], 1) }} on {{ $site['site_name'] }}</span>
          </div>
          <div class="slider-btns">
            <button class="slider-btn" id="revPrev" aria-label="Previous reviews"><i class="fa-solid fa-arrow-left"></i></button>
            <button class="slider-btn" id="revNext" aria-label="Next reviews"><i class="fa-solid fa-arrow-right"></i></button>
          </div>
        </div>
      </div>
    </div>

    <div class="review-track" id="reviewTrack">
      @foreach ($reviews as $review)
      <article class="review-card">
        <div class="stars" role="img" aria-label="{{ $review['rating'] }} out of 5 stars">{!! $stars((float) $review['rating']) !!}</div>
        <p>"{{ $review['body'] }}"</p>
        <div class="review-author">
          <img src="https://picsum.photos/seed/{{ rawurlencode($review['author']) }}/120/120" alt="{{ $review['author'] }}" loading="lazy">
          <div><strong>{{ $review['author'] }}</strong><small>{{ $review['detail'] }}</small></div>
        </div>
      </article>
      @endforeach
    </div>
    <div class="text-center mt-4">
      <a href="{{ url('/reviews') }}" class="btn btn-outline-ink">Read all {{ number_format($rating['count']) }} {{ Str::plural('review', $rating['count']) }}</a>
    </div>
  </div>
</section>
@endif

<!-- =========================================================
     QUOTE CALCULATOR
========================================================== -->
<section class="section quote" id="quote">
  <div class="container">
    <div class="quote-box">
      <div class="row g-0">
        <div class="col-lg-5">
          <div class="quote-intro">
            <h2>Get your price in seconds</h2>
            <p>Choose your service and size. The total updates as you go, with no sign-up needed.</p>
            <ul class="quote-perks list-unstyled">
              <li><i class="fa-solid fa-circle-check"></i>No hidden fees, and a {{ \App\Services\Pricing\Money::displayPrice((string) $pricing['calculator']['minimum']) }} minimum on standard orders</li>
              <li><i class="fa-solid fa-circle-check"></i>Pay securely by card, PayPal or bank transfer</li>
              <li><i class="fa-solid fa-circle-check"></i>Full refund if we can't deliver on time</li>
            </ul>
            @if ($site['support_phone'])
            <div class="quote-help">
              <i class="fa-solid fa-headset"></i>
              <span>Not sure what you need? <a href="{{ $site['phone_href'] }}">Call {{ $site['support_phone'] }}</a></span>
            </div>
            @endif
          </div>
        </div>
        <div class="col-lg-7">
          <form class="quote-form" id="quoteForm" novalidate data-rates='@json($pricing['calculator'])' data-order-url="{{ route('order') }}">
            <div class="service-toggle" role="radiogroup" aria-label="Service type">
              <input type="radio" class="btn-check" name="qService" id="qCertified" value="certified" checked>
              <label for="qCertified"><i class="fa-solid fa-stamp"></i>Certified<small>{{ $pricing['certified'] }} per page</small></label>
              <input type="radio" class="btn-check" name="qService" id="qStandard" value="standard">
              <label for="qStandard"><i class="fa-solid fa-file-pen"></i>Standard<small>{{ $pricing['standard'] }} per word</small></label>
            </div>

            <div class="row g-3">
              <div class="col-sm-6">
                <label class="form-label" for="qFrom">Translate from</label>
                <select class="form-select" id="qFrom">
                  @foreach ($languages as $language)<option value="{{ $language->name_en }}" @selected($language->name_en === $defaultFrom)>{{ $language->name_en }}</option>@endforeach
                  <option>Other</option>
                </select>
              </div>
              <div class="col-sm-6">
                <label class="form-label" for="qTo">Translate to</label>
                <select class="form-select" id="qTo">
                  @foreach ($languages as $language)<option value="{{ $language->name_en }}" @selected($language->name_en === $defaultTo)>{{ $language->name_en }}</option>@endforeach
                  <option>Other</option>
                </select>
              </div>
              <div class="col-sm-6">
                <label class="form-label" for="qAmount" id="qAmountLabel">Number of pages</label>
                <div class="qty">
                  <button type="button" class="qty-btn" data-step="-1" aria-label="Decrease"><i class="fa-solid fa-minus"></i></button>
                  <input type="number" class="form-control" id="qAmount" value="1" min="1">
                  <button type="button" class="qty-btn" data-step="1" aria-label="Increase"><i class="fa-solid fa-plus"></i></button>
                </div>
              </div>
              <div class="col-sm-6">
                <label class="form-label" for="qSpeed">Delivery speed</label>
                <select class="form-select" id="qSpeed">
                  <option value="1">Standard, 24 hours</option>
                  <option value="{{ $pricing['calculator']['rush'] }}">Rush, 12 hours (+{{ $pricing['rush_percent'] }}%)</option>
                </select>
              </div>
              <div class="col-12">
                <div class="form-check addon">
                  <input class="form-check-input" type="checkbox" id="qNotary" value="{{ $pricing['calculator']['notarization'] }}" data-addon="notary">
                  <label class="form-check-label" for="qNotary">Add notarization <span>+{{ $pricing['notarization'] }}</span></label>
                </div>
              </div>
              <div class="col-12">
                <div class="form-check addon">
                  <input class="form-check-input" type="checkbox" id="qApostille" value="{{ $pricing['calculator']['apostille'] }}" data-addon="apostille">
                  <label class="form-check-label" for="qApostille">Add apostille <span>+{{ $pricing['apostille'] }}</span></label>
                </div>
              </div>
            </div>

            <div class="quote-total">
              <div>
                <small>Estimated total</small>
                <span class="total" id="qTotal">${{ number_format($pricing['calculator']['certified'], 2) }}</span>
              </div>
              <a href="{{ route('order') }}" class="btn btn-brand btn-lg" id="qContinue">Continue to upload</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

@if ($faqs->isNotEmpty())
<!-- =========================================================
     FAQ
========================================================== -->
<section class="section faq" id="faq">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-4">
        <div class="section-head text-start">
          <h2>Questions before you order</h2>
          <p>Can't find your answer? Our team replies within 10 minutes, day or night.</p>
          <a href="{{ url('/contact') }}" class="btn btn-outline-ink mt-2"><i class="fa-regular fa-comments"></i>Chat with support</a>
        </div>
      </div>
      <div class="col-lg-8">
        <div class="accordion faq-accordion" id="faqAcc">
          @foreach ($faqs as $faq)
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button @unless ($loop->first) collapsed @endunless" type="button" data-bs-toggle="collapse" data-bs-target="#f{{ $faq->id }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="f{{ $faq->id }}">{{ $faq->question }}</button></h3>
            {{-- Answers are sanitized (inline tags and links only) when saved in Content -> FAQ. --}}
            <div id="f{{ $faq->id }}" class="accordion-collapse collapse @if ($loop->first) show @endif" data-bs-parent="#faqAcc"><div class="accordion-body">{!! $faq->answer !!}</div></div>
          </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>
</section>
@endif

<!-- =========================================================
     CTA BANNER
========================================================== -->
<section class="cta-banner">
  <div class="container">
    <div class="cta-inner">
      <div class="row align-items-center g-4">
        <div class="col-lg-8">
          <h2>Your translation can be ready by this time tomorrow</h2>
          <p>Upload now and a certified linguist starts within the hour.</p>
        </div>
        <div class="col-lg-4 text-lg-end">
          <div class="cta-btns">
            <a href="{{ route('order') }}" class="btn btn-white btn-lg">Start your order</a>
            <a href="#quote" class="btn btn-outline-white btn-lg">Get a quote</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

@endsection
