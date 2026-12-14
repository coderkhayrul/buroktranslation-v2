{{-- Page heading with breadcrumb. Expects $title; optional $sub, $crumbs (label => url or null), $actionsView (view with buttons). --}}
<div class="page-head">
  <div>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb ad-crumb">
        <li class="breadcrumb-item"><a href="{{ route('linguist.dashboard') }}" aria-label="Dashboard"><i class="fa-solid fa-house"></i></a></li>
        @foreach (($crumbs ?? []) as $label => $url)
          @if ($url)
          <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
          @else
          <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
          @endif
        @endforeach
      </ol>
    </nav>
    <h1 class="page-title">{{ $title }}</h1>
    @isset($sub)<p class="page-sub">{{ $sub }}</p>@endisset
  </div>
  @isset($actionsView)
  <div class="page-tools">@include($actionsView)</div>
  @endisset
</div>
