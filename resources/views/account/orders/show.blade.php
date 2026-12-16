@extends('layouts.account')

@section('title', $order->number.' | My Orders | Burok Translation')

@section('account')
@php
  use App\Enums\OrderFileKind;
  use App\Enums\OrderStatus;
  use App\Enums\OrderPaymentStatus;
  use App\Services\Pricing\Money;

  $tz = config('app.display_timezone', 'UTC');
  $when = fn ($at): ?string => $at?->timezone($tz)->format('M j, Y · g:i A');
  $sources = $order->files->where('kind', OrderFileKind::Source);
  $released = $order->files->where('kind', '!=', OrderFileKind::Source)->whereNotNull('released_at');
  $stage = $order->status->stage();
  $steps = [
      ['Order received', 'We have your documents and payment.', $order->placed_at],
      ['Files checked', 'A project manager checked your files are complete and readable.', $order->files_checked_at],
      ['Translating', $linguist ? 'Your linguist is working on it.' : 'A professional linguist is working on it.', $order->translating_at],
      ['Quality review', 'A second linguist reviews the translation.', $order->review_at],
      ['Delivered', 'Your translation is ready to download.', $order->delivered_at],
  ];
  $awaitingTransfer = $order->payments->firstWhere('status', \App\Enums\PaymentStatus::AwaitingTransfer);
@endphp

<div class="acc-crumb"><a href="{{ route('account.orders.index') }}"><i class="fa-solid fa-arrow-left"></i> My orders</a></div>
<div class="acc-head">
  <div>
    <h1>{{ $order->number }}</h1>
    <p>{{ $order->service_type->label() }} · {{ $order->pairLabel() }} · {{ $order->quantityLabel() }}@if ($order->user && $order->user_id !== auth('web')->id()) · placed by {{ $order->user->fullName() }}@endif</p>
  </div>
  @include('account.partials.status', ['status' => $order->status])
</div>

<div class="row g-4">
  <div class="col-xl-7">

    {{-- Payment due --}}
    @if ($order->status === OrderStatus::PendingPayment)
    <section class="acc-card" aria-labelledby="payNow">
      <div class="acc-card-head"><div><h2 id="payNow">Payment</h2><p>We start as soon as your payment arrives.</p></div><strong class="fs-5">{{ Money::display($order->total_cents) }}</strong></div>
      @if ($awaitingTransfer && ! session('bank'))
        <div class="acc-bank">
          <strong><i class="fa-solid fa-building-columns"></i> Waiting for your bank transfer</strong>
          <dl>
            @foreach (array_filter((array) $awaitingTransfer->instructions) as $label => $value)
              <dt>{{ \Illuminate\Support\Str::headline((string) $label) }}</dt><dd>{{ is_scalar($value) ? $value : '' }}</dd>
            @endforeach
          </dl>
        </div>
        <p class="text-muted small mb-2">Already sent it? It can take 1–2 business days to arrive. You can also pay another way:</p>
      @endif
      @include('account.partials.pay-select', ['action' => route('account.orders.pay', $order), 'gateways' => $gateways, 'id' => 'payOrder', 'label' => 'Pay '.Money::display($order->total_cents)])
    </section>
    @endif

    {{-- Progress --}}
    @if ($order->status !== OrderStatus::Cancelled && $order->status !== OrderStatus::PendingPayment)
    <section class="acc-card" aria-labelledby="progress">
      <div class="acc-card-head">
        <h2 id="progress">Progress</h2>
        @if ($order->due_at && $order->status->isOpen())<span class="track-badge">Due {{ $when($order->due_at) }}</span>@endif
        @if ($order->status === OrderStatus::Delivered)<span class="track-badge is-done">Delivered {{ $when($order->delivered_at) }}</span>@endif
      </div>
      <ol class="track-steps list-unstyled">
        @foreach ($steps as $i => [$title, $text, $at])
          @php $state = $stage === null ? 'is-next' : ($i < $stage || ($i === $stage && $order->status === OrderStatus::Delivered) ? 'is-done' : ($i === $stage ? 'is-now' : 'is-next')); @endphp
          <li class="tstep {{ $state }}">
            <span class="tstep-dot" aria-hidden="true"><i class="fa-solid {{ $state === 'is-done' ? 'fa-check' : 'fa-circle' }}"></i></span>
            <div class="tstep-body">
              <div class="tstep-head"><strong>{{ $title }}</strong>@if ($at)<time datetime="{{ $at->toIso8601String() }}">{{ $when($at) }}</time>@endif</div>
              <p>{{ $text }}</p>
            </div>
          </li>
        @endforeach
      </ol>
    </section>
    @elseif ($order->status === OrderStatus::Cancelled)
    <div class="acc-note is-bad"><i class="fa-solid fa-ban"></i><p>This order was cancelled {{ $when($order->cancelled_at) }}. Any refund shows under Payments below.</p></div>
    @endif

    {{-- Files --}}
    <section class="acc-card" aria-labelledby="files">
      <div class="acc-card-head"><div><h2 id="files">Files</h2><p>Your uploads and, once delivered, your translation and certificate.</p></div></div>

      @if ($order->files_deleted_at)
        <div class="acc-note"><i class="fa-solid fa-shield-halved"></i><p>You deleted the files of this order on {{ $when($order->files_deleted_at) }}. They are gone from our servers for good.</p></div>
      @else
        @if ($released->isNotEmpty())
          <h3 class="h6 mb-2">Your translation</h3>
          @foreach ($released as $file)
          <div class="tfile">
            <span class="file-icon" aria-hidden="true"><i class="fa-solid {{ $file->kind === OrderFileKind::Certificate ? 'fa-certificate' : 'fa-file-circle-check' }}"></i></span>
            <div class="file-meta"><strong>{{ $file->name }}</strong><small>{{ $file->kind->label() }} · {{ $file->sizeLabel() }}</small></div>
            <a href="{{ route('account.orders.files.download', [$order, $file]) }}" class="btn btn-brand btn-sm-acc"><i class="fa-solid fa-download"></i> Download</a>
          </div>
          @endforeach
        @elseif ($order->status->isOpen())
          <div class="tfile is-locked">
            <span class="file-icon" aria-hidden="true"><i class="fa-solid fa-lock"></i></span>
            <div class="file-meta"><strong>Translation and certificate</strong><small>Ready to download once delivered.</small></div>
          </div>
        @endif

        @if ($sources->isNotEmpty())
          <h3 class="h6 mb-2 mt-3">Your originals</h3>
          @foreach ($sources as $file)
          <div class="tfile">
            <span class="file-icon" aria-hidden="true"><i class="fa-regular fa-file"></i></span>
            <div class="file-meta"><strong>{{ $file->name }}</strong><small>Original · {{ $file->sizeLabel() }}</small></div>
            <a href="{{ route('account.orders.files.download', [$order, $file]) }}" class="btn btn-outline-ink btn-sm-acc"><i class="fa-solid fa-download"></i> Download</a>
          </div>
          @endforeach
        @endif
      @endif
    </section>

    {{-- Ask for changes --}}
    @if ($order->status === OrderStatus::Delivered && ! $order->files_deleted_at)
    <section class="acc-card" aria-labelledby="revision">
      <div class="acc-card-head"><div><h2 id="revision">Something to change?</h2><p>Free revisions if anything doesn't match your original.</p></div></div>
      @if ($order->revision_requested_at)
        <div class="acc-note"><i class="fa-solid fa-rotate-left"></i><p>You asked for changes on {{ $when($order->revision_requested_at) }}. We're on it and will email you when the updated files are ready.</p></div>
      @else
        <form method="POST" action="{{ route('account.orders.revision', $order) }}" class="acc-form" novalidate data-busy>
          @csrf
          <label class="form-label" for="revBody">What should change?</label>
          <textarea class="form-control @error('body') is-invalid @enderror" id="revBody" name="body" rows="4" maxlength="2000" required placeholder="For example: page 2, the date of birth should read 14 March 1990.">{{ old('body') }}</textarea>
          @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
          <div class="acc-form-actions"><button type="submit" class="btn btn-outline-ink"><i class="fa-solid fa-rotate-left"></i> Ask for changes</button></div>
        </form>
      @endif
    </section>
    @endif

    {{-- Review --}}
    @if ($order->review)
    <section class="acc-card" aria-labelledby="yourReview">
      <div class="acc-card-head"><h2 id="yourReview">Your review</h2>
        <span class="acc-pill {{ $order->review->status === \App\Enums\ReviewStatus::Approved ? 'is-done' : ($order->review->status === \App\Enums\ReviewStatus::Hidden ? '' : 'is-warn') }}">{{ $order->review->status->label() }}</span>
      </div>
      <div class="acc-review">
        <span class="acc-stars-static" aria-label="{{ $order->review->rating }} out of 5 stars">{{ str_repeat('★', $order->review->rating) }}{{ str_repeat('☆', 5 - $order->review->rating) }}</span>
        <h3>{{ $order->review->title }}</h3>
        <p>{{ $order->review->body }}</p>
        @if ($order->review->reply)
          <div class="acc-reply"><strong>Reply from Burok</strong><br>{{ $order->review->reply }}</div>
        @endif
      </div>
    </section>
    @elseif ($canReview)
    <section class="acc-card" aria-labelledby="leaveReview">
      <div class="acc-card-head"><div><h2 id="leaveReview">How did we do?</h2><p>Your review helps other customers choose. It appears once our team has checked it.</p></div></div>
      <form method="POST" action="{{ route('account.orders.review', $order) }}" class="acc-form" novalidate data-busy>
        @csrf
        <fieldset class="mb-3">
          <legend class="form-label">Your rating</legend>
          <div class="acc-stars">
            @for ($i = 5; $i >= 1; $i--)
              <input type="radio" name="rating" id="star{{ $i }}" value="{{ $i }}" @checked((int) old('rating') === $i) required>
              <label for="star{{ $i }}" title="{{ $i }} {{ $i === 1 ? 'star' : 'stars' }}"><i class="fa-solid fa-star" aria-hidden="true"></i><span class="visually-hidden">{{ $i }} {{ $i === 1 ? 'star' : 'stars' }}</span></label>
            @endfor
          </div>
          @error('rating')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </fieldset>
        <div class="row g-3">
          <div class="col-md-7">
            <label class="form-label" for="revTitle">Title</label>
            <input type="text" class="form-control @error('title') is-invalid @enderror" id="revTitle" name="title" maxlength="120" value="{{ old('title') }}" required placeholder="Fast and accepted by USCIS">
            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-md-5">
            <label class="form-label" for="revLocation">City <span class="text-muted fw-normal">(optional)</span></label>
            <input type="text" class="form-control @error('author_location') is-invalid @enderror" id="revLocation" name="author_location" maxlength="80" value="{{ old('author_location') }}" placeholder="Austin, TX">
          </div>
          <div class="col-12">
            <label class="form-label" for="revText">Your review</label>
            <textarea class="form-control @error('body') is-invalid @enderror" id="revText" name="body" rows="4" maxlength="2000" required>{{ old('body') }}</textarea>
            @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="form-text">Shown as “{{ auth('web')->user()->shortName() }}”. Please don't include personal details from your documents.</div>
          </div>
        </div>
        <div class="acc-form-actions"><button type="submit" class="btn btn-brand"><i class="fa-solid fa-star"></i> Send review</button></div>
      </form>
    </section>
    @endif
  </div>

  <div class="col-xl-5">
    <section class="acc-card" aria-labelledby="summary">
      <div class="acc-card-head"><h2 id="summary">Summary</h2></div>
      <dl class="acc-dl">
        <div><dt>Placed</dt><dd>{{ $when($order->placed_at ?? $order->created_at) }}</dd></div>
        <div><dt>Speed</dt><dd>{{ $order->rush ? 'Rush' : 'Standard' }}</dd></div>
        @if ($linguist)<div><dt>Linguist</dt><dd>{{ $linguist->first_name }} {{ mb_substr((string) $linguist->last_name, 0, 1) }}.</dd></div>@endif
        @foreach ((array) ($order->details['lines'] ?? []) as $line)
          <div><dt>{{ $line['label'] }}</dt><dd>{{ Money::display((int) $line['amount_cents']) }}</dd></div>
        @endforeach
        @if ($order->discount_cents > 0)<div><dt>Discount</dt><dd>−{{ Money::display($order->discount_cents) }}</dd></div>@endif
      </dl>
      <div class="acc-total"><span>Total</span><strong>{{ Money::display($order->total_cents) }}</strong></div>
      <p class="mt-2 mb-0 small text-muted">
        Payment: {{ $order->payment_status->label() }}
        @if ($order->payment_status === OrderPaymentStatus::OnAccount) — billed on your company's monthly invoice. @endif
        @if ($order->invoice) · <a href="{{ route('account.invoices.pdf', $order->invoice) }}">Invoice {{ $order->invoice->number }}</a>@endif
      </p>
    </section>

    @if ($order->shipment)
    <section class="acc-card" aria-labelledby="shipping">
      <div class="acc-card-head"><h2 id="shipping">Printed copy</h2><span class="acc-pill">{{ $order->shipment->status->label() }}</span></div>
      <dl class="acc-dl">
        <div><dt>Method</dt><dd>{{ $order->shipment->method->label() }}</dd></div>
        <div><dt>To</dt><dd>{{ $order->shipment->recipient_name }}<br><span class="fw-normal">{{ $order->shipment->address_line }}, {{ $order->shipment->city }} {{ $order->shipment->postal_code }}, {{ $order->shipment->country }}</span></dd></div>
        @if ($order->shipment->tracking_number)<div><dt>Tracking</dt><dd>{{ $order->shipment->tracking_number }}</dd></div>@endif
      </dl>
    </section>
    @endif

    @if ($order->payments->isNotEmpty() || $order->refunds->isNotEmpty())
    <section class="acc-card" aria-labelledby="orderPayments">
      <div class="acc-card-head"><h2 id="orderPayments">Payments</h2><a href="{{ route('account.billing') }}">All billing</a></div>
      <dl class="acc-dl">
        @foreach ($order->payments->where('status', '!=', \App\Enums\PaymentStatus::Pending) as $payment)
          <div><dt>{{ $payment->gateway->label() }} · {{ $payment->status->label() }}</dt><dd>{{ Money::display($payment->amount_cents) }}</dd></div>
        @endforeach
        @foreach ($order->refunds as $refund)
          <div><dt>Refund · {{ $refund->status->label() }}</dt><dd>−{{ Money::display($refund->amount_cents) }}</dd></div>
        @endforeach
      </dl>
    </section>
    @endif

    @if ($canDeleteFiles && ($order->files->isNotEmpty()))
    <section class="acc-card is-danger" aria-labelledby="privacy">
      <div class="acc-card-head"><div><h2 id="privacy"><i class="fa-solid fa-shield-halved text-danger"></i> Delete my files</h2><p>Remove your originals and translations from our servers for good. Your order and invoice stay for your records.</p></div></div>
      <form method="POST" action="{{ route('account.orders.files.destroy', $order) }}" data-confirm="Delete all {{ $order->files->count() }} files of {{ $order->number }} for good? You won't be able to download them again and this can't be undone.">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger-acc w-100"><i class="fa-solid fa-trash-can"></i> Delete my files</button>
      </form>
    </section>
    @endif
  </div>
</div>
@endsection
