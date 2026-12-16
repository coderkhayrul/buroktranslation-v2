@extends('layouts.admin')

@section('title', 'Ticket '.$ticket->number)

@php $tz = config('app.display_timezone', 'UTC'); @endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => $ticket->subject,
      'sub' => $ticket->number.' · opened '.$ticket->created_at->timezone($tz)->format('M j, Y g:i A'),
      'crumbs' => ['Support' => null, 'Tickets' => route('admin.tickets.index'), $ticket->number => null],
  ])

  <div class="row g-3">
    <div class="col-lg-8">
      <section class="ad-card h-auto" aria-labelledby="tkThread">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="tkThread">Conversation</h2>
          <span class="status {{ $ticket->status->badge() }}">{{ $ticket->status->label() }}</span>
        </div>
        <ol class="list-unstyled mb-0">
          @foreach ($ticket->replies as $reply)
          <li class="ad-note mb-3 @if ($reply->is_internal) border-warning @endif">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-1">
              <strong>
                @if ($reply->isFromStaff()){{ $reply->admin?->name ?? 'Team' }} <span class="role-chip">Team</span>@else{{ $reply->user?->fullName() ?? $ticket->name }}@endif
                @if ($reply->is_internal)<span class="status s-review"><i class="fa-solid fa-lock"></i>Internal note</span>@endif
              </strong>
              <small class="muted">{{ $reply->created_at->timezone($tz)->format('M j, Y g:i A') }}</small>
            </div>
            <p class="mb-0" style="white-space: pre-line;">{{ $reply->body }}</p>
          </li>
          @endforeach
        </ol>
      </section>

      @can('reply', $ticket)
      <section class="ad-card h-auto mt-3" aria-labelledby="tkReply">
        <div class="ad-card-head p-0 mb-3"><h2 id="tkReply">Reply</h2></div>
        <form method="POST" action="{{ route('admin.tickets.reply', $ticket) }}" class="ad-form" novalidate>
          @csrf
          <label class="form-label visually-hidden" for="f_body">Reply</label>
          <textarea class="form-control @error('body') is-invalid @enderror" id="f_body" name="body" rows="6" maxlength="10000" required>{{ old('body') }}</textarea>
          @error('body')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
          <div class="row g-3 mt-1">
            <div class="col-md-6">@include('admin.settings.partials.switch', ['name' => 'is_internal', 'label' => 'Internal note', 'checked' => false, 'hint' => 'Only the team sees it; nothing is emailed.'])</div>
            <div class="col-md-6">
              <label class="form-label" for="f_reply_status">Then set status</label>
              <select class="form-select" id="f_reply_status" name="status">
                <option value="">Automatic</option>
                @foreach (App\Enums\TicketStatus::cases() as $s)<option value="{{ $s->value }}" @selected(old('status') === $s->value)>{{ $s->label() }}</option>@endforeach
              </select>
            </div>
          </div>
          <div class="ad-form-actions">
            <button type="submit" class="btn btn-brand" data-busy="Sending…"><i class="fa-solid fa-reply"></i>Send</button>
            <span class="form-text">Replies are emailed to {{ $ticket->email }}.</span>
          </div>
        </form>
      </section>
      @endcan
    </div>

    <div class="col-lg-4">
      <section class="ad-card h-auto" aria-labelledby="tkDetails">
        <div class="ad-card-head p-0 mb-3"><h2 id="tkDetails">Details</h2></div>
        <ul class="sys-list list-unstyled">
          <li><span>Customer</span><span class="text-end">@if ($ticket->user && auth('admin')->user()->can('customers.view'))<a href="{{ route('admin.customers.show', $ticket->user) }}">{{ $ticket->name }}</a>@else{{ $ticket->name }}@endif<small class="d-block muted">{{ $ticket->email }}</small></span></li>
          <li><span>Order</span><span class="text-end">@if ($ticket->order)@can('orders.view')<a href="{{ route('admin.orders.show', $ticket->order) }}">{{ $ticket->order->number }}</a>@else{{ $ticket->order->number }}@endcan @else — @endif</span></li>
          <li><span>Priority</span><span class="text-end"><span class="status {{ $ticket->priority->badge() }}">{{ $ticket->priority->label() }}</span></span></li>
          <li><span>Assigned</span><span class="text-end">{{ $ticket->assignee?->name ?? 'Nobody' }}</span></li>
          @if ($ticket->closed_at)<li><span>Closed</span><span class="text-end">{{ $ticket->closed_at->timezone($tz)->format('M j, Y') }}</span></li>@endif
        </ul>

        @can('update', $ticket)
        <form method="POST" action="{{ route('admin.tickets.update', $ticket) }}" class="ad-form mt-3" novalidate>
          @csrf
          @method('PATCH')
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label" for="f_status">Status</label>
              <select class="form-select @error('status') is-invalid @enderror" id="f_status" name="status">
                @foreach (App\Enums\TicketStatus::cases() as $s)<option value="{{ $s->value }}" @selected($ticket->status === $s)>{{ $s->label() }}</option>@endforeach
              </select>
            </div>
            <div class="col-12">
              <label class="form-label" for="f_priority">Priority</label>
              <select class="form-select" id="f_priority" name="priority">
                @foreach (App\Enums\TicketPriority::cases() as $p)<option value="{{ $p->value }}" @selected($ticket->priority === $p)>{{ $p->label() }}</option>@endforeach
              </select>
            </div>
            <div class="col-12">
              <label class="form-label" for="f_assigned_admin_id">Assigned to</label>
              <select class="form-select @error('assigned_admin_id') is-invalid @enderror" id="f_assigned_admin_id" name="assigned_admin_id">
                <option value="">Nobody</option>
                @foreach ($admins as $admin)<option value="{{ $admin->id }}" @selected($ticket->assigned_admin_id === $admin->id)>{{ $admin->name }}</option>@endforeach
              </select>
              @error('assigned_admin_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
          </div>
          <div class="ad-form-actions"><button type="submit" class="btn btn-ghost-ad"><i class="fa-solid fa-check"></i>Update ticket</button></div>
        </form>
        @endcan
      </section>
    </div>
  </div>
@endsection
