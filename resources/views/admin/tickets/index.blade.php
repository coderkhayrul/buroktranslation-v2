@extends('layouts.admin')

@section('title', 'Support tickets')

@php $tz = config('app.display_timezone', 'UTC'); @endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Support tickets',
      'sub' => 'Customer conversations. Urgent and high priority tickets are listed first.',
      'crumbs' => ['Support' => null, 'Tickets' => null],
      'actionsView' => 'admin.tickets.actions-index',
  ])

  <section class="ad-card ad-card-flush" aria-labelledby="tkTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="tkTitle">{{ $tabs[$filters['tab']] }}</h2>
        <p class="ad-card-sub">Replying moves an open ticket to “Waiting for customer”.</p>
      </div>
      <form method="GET" action="{{ route('admin.tickets.index') }}" class="filter-bar" role="search">
        <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
        <select name="priority" class="form-select form-select-sm w-auto" aria-label="Priority">
          <option value="">Any priority</option>
          @foreach (App\Enums\TicketPriority::cases() as $p)<option value="{{ $p->value }}" @selected($filters['priority'] === $p->value)>{{ $p->label() }}</option>@endforeach
        </select>
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Number, subject or email" aria-label="Search tickets" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter tickets">
      @foreach ($tabs as $value => $label)
        @php $active = $filters['tab'] === $value; @endphp
        <a href="{{ route('admin.tickets.index', array_filter(['tab' => $value, 'q' => $filters['q'], 'priority' => $filters['priority']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$value] }}</span></a>
      @endforeach
    </nav>

    @if ($tickets->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-headset"></i><p>No tickets match this view.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Ticket</th>
            <th scope="col">Customer</th>
            <th scope="col">Priority</th>
            <th scope="col">Status</th>
            <th scope="col">Assigned</th>
            <th scope="col">Last reply</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($tickets as $ticket)
          <tr>
            <td class="cell-main"><a href="{{ route('admin.tickets.show', $ticket) }}" class="o-id">{{ $ticket->number }}<small>{{ Str::limit($ticket->subject, 70) }}@if ($ticket->order) · {{ $ticket->order->number }}@endif</small></a></td>
            <td class="cell-inline">{{ $ticket->name }}<small class="d-block muted">{{ $ticket->email }}</small></td>
            <td class="cell-inline"><span class="status {{ $ticket->priority->badge() }}">{{ $ticket->priority->label() }}</span></td>
            <td class="cell-inline"><span class="status {{ $ticket->status->badge() }}">{{ $ticket->status->label() }}</span></td>
            <td class="cell-inline">{{ $ticket->assignee?->name ?? '—' }}</td>
            <td class="cell-inline"><span class="muted" title="{{ $ticket->last_reply_at?->timezone($tz)->format('M j, Y g:i A') }}">{{ $ticket->last_reply_at?->diffForHumans() ?? '—' }}</span><small class="d-block muted">{{ $ticket->replies_count }} {{ Str::plural('message', $ticket->replies_count) }}</small></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $tickets->firstItem() ?? 0 }}–{{ $tickets->lastItem() ?? 0 }} of {{ $tickets->total() }}</small>
      {{ $tickets->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
