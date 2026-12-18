@section('title', $errorPage['title'].' | '.$errorPage['site_name'])
@section('meta_robots', 'noindex, nofollow')

@push('styles')
  <link rel="stylesheet" href="{{ asset('frontend/css/errors.css') }}">
@endpush

@section('content')
<section class="err-page" aria-labelledby="errTitle">
  <div class="container">
    <div class="err-panel">
      <div class="row align-items-center g-4 g-lg-5">
        <div class="col-lg-7">
          <span class="err-badge"><span class="err-code">{{ $errorPage['code'] }}</span>{{ $errorPage['badge'] }}</span>
          <h1 id="errTitle">{{ $errorPage['title'] }}</h1>
          <p class="err-message">{{ $errorPage['message'] }}</p>

          <div class="err-actions">
            @if ($errorPage['primary'])<a href="{{ $errorPage['primary']['href'] }}" class="btn btn-brand btn-lg">{{ $errorPage['primary']['label'] }}</a>@endif
            @if ($errorPage['secondary'])<a href="{{ $errorPage['secondary']['href'] }}" class="btn btn-outline-white btn-lg">{{ $errorPage['secondary']['label'] }}</a>@endif
          </div>

          @if ($errorPage['support'])
          <ul class="err-support list-unstyled">
            @isset($errorPage['support']['phone'])<li><i class="fa-solid fa-phone" aria-hidden="true"></i><a href="tel:{{ preg_replace('/[^\d+]/', '', $errorPage['support']['phone']) }}">{{ $errorPage['support']['phone'] }}</a></li>@endisset
            @isset($errorPage['support']['email'])<li><i class="fa-solid fa-envelope" aria-hidden="true"></i><a href="mailto:{{ $errorPage['support']['email'] }}">{{ $errorPage['support']['email'] }}</a></li>@endisset
          </ul>
          @endif

          @if ($errorPage['reference'])
          <p class="err-ref">Reference: <code>{{ $errorPage['reference'] }}</code><span>Give our support team this reference and they can find what happened.</span></p>
          @endif
        </div>

        <div class="col-lg-5 d-none d-lg-block" aria-hidden="true">
          <div class="err-doc">
            <span class="err-doc-icon"><i class="fa-solid {{ $errorPage['icon'] }}"></i></span>
            <span class="err-line w-75"></span><span class="err-line"></span><span class="err-line w-50"></span>
            <span class="err-doc-code">{{ $errorPage['code'] }}</span>
            <span class="err-line"></span><span class="err-line w-75"></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection
