@extends('layouts.admin')

@section('title', $account->name)

@php
    $tz = config('app.display_timezone', 'UTC');
    $money = fn (int $c): string => \App\Services\Pricing\Money::display($c);
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => $account->name,
      'sub' => ($account->net_terms ? 'Net-'.$account->net_terms_days.' billing' : 'Pays per order').' · '.$account->members->count().' of '.$account->seat_limit.' seats used',
      'crumbs' => ['Customers' => route('admin.customers.index'), 'Business accounts' => route('admin.business-accounts.index'), $account->name => null],
  ])

  @include('admin.partials.flash', ['keys' => ['member', 'role']])

  <div class="row g-3">
    <div class="col-lg-8">
      <section class="ad-card ad-card-flush h-auto" aria-labelledby="baTeam">
        <div class="ad-card-head pad">
          <div>
            <h2 id="baTeam">Team</h2>
            <p class="ad-card-sub">{{ $account->members->count() + $account->pendingInvitations->count() }} of {{ $account->seat_limit }} seats used. Owners and admins invite people from their account.</p>
          </div>
        </div>
        <div class="table-responsive-ad">
          <table class="ad-table no-check">
            <thead>
              <tr>
                <th scope="col">Person</th>
                <th scope="col">Role</th>
                <th scope="col">Status</th>
                <th scope="col" class="col-act"><span class="visually-hidden">Actions</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach ($account->members as $member)
              <tr>
                <td><a href="{{ route('admin.customers.show', $member) }}" class="o-cust"><span class="o-av" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) $member->first_name, 0, 1).mb_substr((string) $member->last_name, 0, 1)) }}</span><span><strong>{{ $member->fullName() }}</strong><small>{{ $member->email }}</small></span></a></td>
                <td class="cell-inline">{{ $member->team_role?->label() }}</td>
                <td class="cell-inline"><span class="status {{ $member->status->badge() }}">{{ $member->status->label() }}</span></td>
                <td class="col-act">
                  @can('manage', $account)
                    @if ($member->team_role !== \App\Enums\TeamRole::Owner)
                    <form method="POST" action="{{ route('admin.business-accounts.members.destroy', [$account, $member]) }}" data-confirm="Remove {{ $member->email }} from {{ $account->name }}? Their account becomes a personal account; their orders stay with the company.">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="row-menu" aria-label="Remove {{ $member->email }}"><i class="fa-solid fa-user-minus"></i></button>
                    </form>
                    @endif
                  @endcan
                </td>
              </tr>
              @endforeach
              @foreach ($account->pendingInvitations as $invitation)
              <tr>
                <td><span class="o-cust"><span class="o-av" aria-hidden="true"><i class="fa-regular fa-envelope"></i></span><span><strong>{{ $invitation->email }}</strong><small>Invited by {{ $invitation->invitedBy?->fullName() ?? '—' }}</small></span></span></td>
                <td class="cell-inline">{{ $invitation->role->label() }}</td>
                <td class="cell-inline"><span class="status s-new">Invited</span><small class="d-block muted">Expires {{ $invitation->expires_at->timezone($tz)->format('M j') }}</small></td>
                <td class="col-act"></td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </section>

      <section class="ad-card ad-card-flush h-auto mt-3" aria-labelledby="baOrders">
        <div class="ad-card-head pad"><div><h2 id="baOrders">Orders</h2><p class="ad-card-sub">{{ number_format($orders->total()) }} {{ \Illuminate\Support\Str::plural('order', $orders->total()) }} by the team</p></div></div>
        @if ($orders->isEmpty())
          <div class="tbl-empty"><i class="fa-solid fa-inbox"></i><p>No orders yet.</p></div>
        @else
        <div class="table-responsive-ad">
          <table class="ad-table no-check">
            <thead>
              <tr>
                <th scope="col">Order</th>
                <th scope="col">Service</th>
                <th scope="col" class="text-end">Total</th>
                <th scope="col">Payment</th>
                <th scope="col">Status</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($orders as $order)
              <tr>
                <td class="cell-main">@can('orders.view')<a href="{{ route('admin.orders.show', $order) }}" class="o-id">@else<span class="o-id">@endcan{{ $order->number }}<small>{{ $order->user?->fullName() ?? $order->customer_name }} · {{ $order->created_at->timezone($tz)->format('M j, Y') }}</small>@can('orders.view')</a>@else</span>@endcan</td>
                <td class="cell-inline">{{ $order->service_type->label() }}<small class="d-block muted">{{ $order->pairLabel() }} · {{ $order->quantityLabel() }}</small></td>
                <td class="num">{{ $money($order->total_cents) }}</td>
                <td class="cell-inline"><span class="status {{ $order->payment_status->badge() }}">{{ $order->payment_status->label() }}</span></td>
                <td class="cell-inline"><span class="status {{ $order->status->badge() }}"><i class="fa-solid {{ $order->status->icon() }}"></i>{{ $order->status->label() }}</span></td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <div class="tbl-foot pad">
          <small>Showing {{ $orders->firstItem() ?? 0 }}–{{ $orders->lastItem() ?? 0 }} of {{ $orders->total() }}</small>
          {{ $orders->links('partials.admin.pagination') }}
        </div>
        @endif
      </section>
    </div>

    <div class="col-lg-4">
      <section class="ad-card h-auto" aria-labelledby="baCompany">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="baCompany">Company</h2>
          <span class="status {{ $account->status->badge() }}">{{ $account->status->label() }}</span>
        </div>
        <ul class="sys-list list-unstyled">
          <li><span>Billing email</span><span class="text-end">{{ $account->billing_email }}</span></li>
          @if ($account->phone)<li><span>Phone</span><span class="text-end">{{ $account->phone }}</span></li>@endif
          @if ($account->tax_id)<li><span>Tax ID</span><span class="text-end">{{ $account->tax_id }}</span></li>@endif
          @if ($account->address_line || $account->city)<li><span>Address</span><span class="text-end">{{ $account->address_line }}<small class="d-block muted">{{ trim($account->postal_code.' '.$account->city) }}{{ $account->country ? ', '.$account->country : '' }}</small></span></li>@endif
          <li><span>Certified rate</span><span class="text-end">{{ $account->page_rate_cents !== null ? $money($account->page_rate_cents).' / page' : 'Standard' }}</span></li>
          <li><span>Standard rate</span><span class="text-end">{{ $account->word_rate_micros !== null ? \App\Services\Pricing\Money::displayRate($account->word_rate_micros).' / word' : 'Standard' }}</span></li>
          <li><span>Payment terms</span><span class="text-end">{{ $account->net_terms ? 'Net-'.$account->net_terms_days.' (monthly invoice)' : 'Pay per order' }}</span></li>
          <li><span>Seats</span><span class="text-end">{{ $account->seat_limit }}</span></li>
          <li><span>Since</span><span class="text-end">{{ $account->created_at->timezone($tz)->format('M j, Y') }}</span></li>
        </ul>
        @if ($account->notes)
          <h3 class="h6 mt-3">Notes</h3>
          <p class="mb-0" style="white-space: pre-line;">{{ $account->notes }}</p>
        @endif
        @can('manage', $account)
          <div class="mt-3"><a href="{{ route('admin.business-accounts.edit', $account) }}" class="btn btn-ghost-ad"><i class="fa-solid fa-pen"></i>Edit</a></div>
        @endcan
      </section>

      <section class="ad-card h-auto mt-3" aria-labelledby="baInvoices">
        <div class="ad-card-head p-0 mb-3"><h2 id="baInvoices">Invoices</h2></div>
        @if ($invoices->isEmpty())
          <p class="ad-card-sub mb-0">No invoices yet. Monthly invoices are issued from Finance → Invoices.</p>
        @else
        <ul class="sys-list list-unstyled">
          @foreach ($invoices as $invoice)
            <li>
              <span>@can('payments.view')<a href="{{ route('admin.invoices.show', $invoice) }}">{{ $invoice->number }}</a>@else{{ $invoice->number }}@endcan<small class="d-block muted">{{ $invoice->period_start ? $invoice->period_start->format('F Y') : $invoice->issued_at->timezone($tz)->format('M j, Y') }}@if ($invoice->due_at && $invoice->status === \App\Enums\InvoiceStatus::Open) · due {{ $invoice->due_at->timezone($tz)->format('M j') }}@endif</small></span>
              <span class="text-end">{{ $money($invoice->total_cents) }}<small class="d-block"><span class="status {{ $invoice->status->badge() }}">{{ $invoice->status->label() }}</span></small></span>
            </li>
          @endforeach
        </ul>
        @endif
      </section>
    </div>
  </div>
@endsection
