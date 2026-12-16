@extends('layouts.admin')

@section('title', 'Invoices')

@php
    $money = fn (int $cents): string => \App\Services\Pricing\Money::display($cents);
    $tz = config('app.display_timezone', 'UTC');
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Invoices',
      'sub' => 'Personal orders get an invoice when paid.'.(\App\Models\BusinessAccount::enabled() ? ' Business accounts get one invoice a month, issued on the 1st.' : ''),
      'crumbs' => ['Finance' => null, 'Invoices' => null],
      'actionsView' => 'admin.invoices.partials.actions-index',
  ])

  <section class="ad-card ad-card-flush" aria-labelledby="invTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="invTitle">All invoices</h2>
        <p class="ad-card-sub">{{ number_format($invoices->total()) }} shown</p>
      </div>
      <form method="GET" action="{{ route('admin.invoices.index') }}" class="filter-bar" role="search">
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Invoice, order or customer" aria-label="Search invoices" maxlength="100"></div>
        <select name="type" class="form-select" aria-label="Filter by type">
          <option value="">Any type</option>
          @foreach ($types as $type)<option value="{{ $type->value }}" @selected($filters['type'] === $type->value)>{{ $type->label() }}</option>@endforeach
        </select>
        <select name="status" class="form-select" aria-label="Filter by status">
          <option value="">Any status</option>
          @foreach ($statuses as $status)<option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>@endforeach
        </select>
        <input type="month" name="month" value="{{ $filters['month'] }}" class="form-control form-control-ad" aria-label="Issued in month">
        <button type="submit" class="btn btn-ghost-ad btn-sm">Filter</button>
        @if (array_filter($filters))<a href="{{ route('admin.invoices.index') }}" class="btn btn-ghost-ad btn-sm">Clear</a>@endif
      </form>
    </div>

    @if ($invoices->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-file-invoice-dollar"></i><p>No invoices match this view.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Invoice</th>
            <th scope="col">Billed to</th>
            <th scope="col">Type</th>
            <th scope="col" class="text-end">Total</th>
            <th scope="col">Status</th>
            <th scope="col">Issued</th>
            <th scope="col" class="col-act"><span class="visually-hidden">PDF</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($invoices as $invoice)
          <tr>
            <td class="cell-main"><a href="{{ route('admin.invoices.show', $invoice) }}" class="o-id">{{ $invoice->number }}</a></td>
            <td><span class="o-cust"><span class="o-av" aria-hidden="true">{{ \Illuminate\Support\Str::of((($invoice->billed_to['company'] ?? '') ?: ($invoice->billed_to['name'] ?? '')))->explode(' ')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}</span><span><strong>{{ (($invoice->billed_to['company'] ?? '') ?: ($invoice->billed_to['name'] ?? '')) }}</strong><small>{{ $invoice->billed_to['email'] ?? '' }}</small></span></span></td>
            <td class="cell-inline"><span class="muted">{{ $invoice->type === \App\Enums\InvoiceType::Monthly ? $invoice->period_start->format('F Y') : 'Order '.$invoice->order?->number }}</span></td>
            <td class="num"><strong>{{ $money($invoice->total_cents) }}</strong></td>
            <td class="cell-inline"><span class="status {{ $invoice->status->badge() }}">{{ $invoice->status->label() }}</span></td>
            <td class="cell-inline"><span class="muted">{{ $invoice->issued_at->timezone($tz)->format('M j, Y') }}</span></td>
            <td class="col-act"><a href="{{ route('admin.invoices.pdf', $invoice) }}" class="row-menu" aria-label="Download {{ $invoice->number }} as PDF" title="Download PDF"><i class="fa-solid fa-file-arrow-down"></i></a></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $invoices->firstItem() ?? 0 }}–{{ $invoices->lastItem() ?? 0 }} of {{ $invoices->total() }}</small>
      {{ $invoices->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
