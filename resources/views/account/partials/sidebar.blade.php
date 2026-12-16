@php
  $me = auth('web')->user();
  $initials = mb_strtoupper(mb_substr((string) $me->first_name, 0, 1).mb_substr((string) $me->last_name, 0, 1));
  $awaitingCount = \App\Models\Order::query()->visibleTo($me)->where('status', \App\Enums\OrderStatus::PendingPayment->value)->count();
  $links = [
      ['route' => 'account.dashboard', 'match' => 'account.dashboard', 'icon' => 'fa-gauge-high', 'label' => 'Overview'],
      ['route' => 'account.orders.index', 'match' => 'account.orders.*', 'icon' => 'fa-box-archive', 'label' => 'My orders'],
      ['route' => 'account.billing', 'match' => ['account.billing', 'account.quotes.*'], 'icon' => 'fa-receipt', 'label' => 'Payments & invoices', 'count' => $awaitingCount],
      ['route' => 'account.profile', 'match' => 'account.profile', 'icon' => 'fa-user-gear', 'label' => \App\Models\BusinessAccount::enabled() && $me->businessAccount ? 'Profile & team' : 'Profile & security'],
  ];
@endphp
<aside class="acc-side" aria-label="My account">
  <div class="acc-user">
    <span class="acc-avatar" aria-hidden="true">{{ $initials }}</span>
    <div>
      <strong>{{ $me->fullName() }}</strong>
      <small>{{ $me->email }}</small>
    </div>
  </div>

  <nav>
    <ul class="acc-nav">
      @foreach ($links as $link)
        @php $active = request()->routeIs(...(array) $link['match']); @endphp
        <li>
          <a href="{{ route($link['route']) }}" class="@if ($active) active @endif" @if ($active) aria-current="page" @endif>
            <i class="fa-solid {{ $link['icon'] }}" aria-hidden="true"></i>{{ $link['label'] }}
            @if (($link['count'] ?? 0) > 0)<span class="acc-count" title="Waiting for payment">{{ $link['count'] }}</span>@endif
          </a>
        </li>
      @endforeach
      <li class="acc-nav-sep" aria-hidden="true"></li>
      <li>
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>Log out</button>
        </form>
      </li>
    </ul>
  </nav>

  @if (\App\Models\BusinessAccount::enabled() && $me->businessAccount)
  <div class="acc-company">
    <strong><i class="fa-solid fa-building"></i>{{ $me->businessAccount->name }}</strong>
    {{ $me->team_role?->label() }}@if ($me->businessAccount->canOrderOnAccount()) · Net-{{ $me->businessAccount->net_terms_days }} billing @endif
  </div>
  @endif

  <a href="{{ url('/order') }}" class="btn btn-brand w-100 acc-side-cta"><i class="fa-solid fa-plus"></i> New order</a>
</aside>
