@php
  /** @var \App\Models\Order $order */
  $tz = config('app.display_timezone', 'UTC');
@endphp
<li>
  <a href="{{ route('account.orders.show', $order) }}" class="acc-order">
    <div class="acc-order-main">
      <span class="file-icon" aria-hidden="true"><i class="fa-solid {{ $order->service_type === \App\Enums\ServiceType::Certified ? 'fa-stamp' : 'fa-language' }}"></i></span>
      <div>
        <strong>{{ $order->number }}</strong>
        <small>{{ $order->service_type->label() }} · {{ $order->pairLabel() }} · {{ $order->quantityLabel() }}</small>
      </div>
    </div>
    <div class="acc-order-meta">
      @if ($order->status === \App\Enums\OrderStatus::Delivered && $order->delivered_at)
        <strong>Delivered</strong><small>{{ $order->delivered_at->timezone($tz)->format('M j, Y') }}</small>
      @elseif ($order->due_at && $order->status->isOpen())
        <strong>Due {{ $order->due_at->timezone($tz)->format('M j') }}</strong><small>{{ $order->due_at->timezone($tz)->format('g:i A') }}</small>
      @else
        <strong>Placed</strong><small>{{ ($order->placed_at ?? $order->created_at)->timezone($tz)->format('M j, Y') }}</small>
      @endif
      @if (($showOwner ?? false) && $order->user && $order->user_id !== auth('web')->id())
        <small><i class="fa-regular fa-user"></i> {{ $order->user->fullName() }}</small>
      @endif
    </div>
    <div class="acc-order-end">
      @include('account.partials.status', ['status' => $order->status])
      <b>{{ \App\Services\Pricing\Money::display($order->total_cents) }}</b>
    </div>
  </a>
</li>
