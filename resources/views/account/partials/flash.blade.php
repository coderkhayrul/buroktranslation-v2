@if (request()->boolean('verified'))
<div class="auth-alert show success" role="status"><i class="fa-solid fa-circle-check"></i>Your email is confirmed. Welcome to Burok.</div>
@endif
@if (session('status'))
<div class="auth-alert show success" role="status"><i class="fa-solid fa-circle-check"></i><span>{{ session('status') }}</span></div>
@endif
@if ($errors->any())
<div class="auth-alert show error" role="alert"><i class="fa-solid fa-circle-exclamation"></i><span>{{ $errors->first() }}</span></div>
@endif
@if (session('bank'))
@php $bank = (array) session('bank'); @endphp
<div class="acc-bank" role="status">
  <strong><i class="fa-solid fa-building-columns"></i> Pay by bank transfer</strong>
  <div>We start as soon as the money arrives. Use the reference exactly as shown.</div>
  <dl>
    @foreach ($bank as $label => $value)
      <dt>{{ \Illuminate\Support\Str::headline((string) $label) }}</dt><dd>{{ is_scalar($value) ? $value : '' }}</dd>
    @endforeach
  </dl>
</div>
@endif
