{{-- Server feedback shown in the design's .auth-alert box. Pass $id for the element id. --}}
@if (session('status'))
<div class="auth-alert show success" id="{{ $id ?? 'authAlert' }}" role="alert"><i class="fa-solid fa-circle-check"></i>{{ session('status') }}</div>
@elseif ($errors->any() && ($summary ?? false))
<div class="auth-alert show error" id="{{ $id ?? 'authAlert' }}" role="alert"><i class="fa-solid fa-circle-exclamation"></i>{{ $errors->first() }}</div>
@else
<div class="auth-alert" id="{{ $id ?? 'authAlert' }}" role="alert"></div>
@endif
