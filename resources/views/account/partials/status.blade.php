@php
  /** @var \App\Enums\OrderStatus $status */
  $class = match ($status) {
      \App\Enums\OrderStatus::Delivered => 'is-done',
      \App\Enums\OrderStatus::PendingPayment => 'is-warn',
      \App\Enums\OrderStatus::Cancelled => 'is-bad',
      default => 'is-progress',
  };
@endphp
<span class="acc-pill {{ $class }}"><i class="fa-solid {{ $status->icon() }}" aria-hidden="true"></i>{{ $status->label() }}</span>
