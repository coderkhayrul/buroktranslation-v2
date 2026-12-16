@extends('layouts.admin')

@section('title', 'Message from '.$inquiry->name)

@php
    $tz = config('app.display_timezone', 'UTC');
    $archived = $inquiry->status === App\Enums\ContactMessageStatus::Archived;
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => $inquiry->subject,
      'sub' => $inquiry->name.' · '.$inquiry->created_at->timezone($tz)->format('M j, Y g:i A'),
      'crumbs' => ['Support' => null, 'Messages' => route('admin.messages.index'), 'Message' => null],
  ])

  @include('admin.partials.flash', ['keys' => ['message']])

  <div class="row g-3">
    <div class="col-lg-8">
      <section class="ad-card h-auto" aria-labelledby="msBody">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="msBody">Message</h2>
          <span class="status {{ $inquiry->status->badge() }}">{{ $inquiry->status->label() }}</span>
        </div>
        <p style="white-space: pre-line;">{{ $inquiry->message }}</p>

        @foreach ($inquiry->replies as $reply)
        <div class="ad-note mt-3">
          <div class="d-flex flex-wrap justify-content-between gap-2 mb-1">
            <strong>{{ $reply->admin?->name ?? 'Team' }} <span class="role-chip">Team</span></strong>
            <small class="muted">{{ $reply->created_at->timezone($tz)->format('M j, Y g:i A') }}</small>
          </div>
          <p class="mb-0" style="white-space: pre-line;">{{ $reply->body }}</p>
        </div>
        @endforeach
      </section>

      @can('reply', $inquiry)
      @unless ($inquiry->support_ticket_id)
      <section class="ad-card h-auto mt-3" aria-labelledby="msReply">
        <div class="ad-card-head p-0 mb-3"><h2 id="msReply">Reply by email</h2></div>
        <form method="POST" action="{{ route('admin.messages.reply', $inquiry) }}" class="ad-form" novalidate>
          @csrf
          <label class="form-label visually-hidden" for="f_body">Reply</label>
          <textarea class="form-control @error('body') is-invalid @enderror" id="f_body" name="body" rows="6" maxlength="10000" required>{{ old('body') }}</textarea>
          @error('body')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
          <div class="ad-form-actions">
            <button type="submit" class="btn btn-brand" data-busy="Sending…"><i class="fa-solid fa-reply"></i>Send reply</button>
            <span class="form-text">Sent to {{ $inquiry->email }}.</span>
          </div>
        </form>
      </section>
      @endunless
      @endcan
    </div>

    <div class="col-lg-4">
      <section class="ad-card h-auto" aria-labelledby="msFrom">
        <div class="ad-card-head p-0 mb-3"><h2 id="msFrom">From</h2></div>
        <ul class="sys-list list-unstyled">
          <li><span>Name</span><span class="text-end">{{ $inquiry->name }}</span></li>
          <li><span>Email</span><span class="text-end text-break"><a href="mailto:{{ $inquiry->email }}">{{ $inquiry->email }}</a></span></li>
          @if ($inquiry->phone)<li><span>Phone</span><span class="text-end">{{ $inquiry->phone }}</span></li>@endif
          @if ($inquiry->ticket)<li><span>Ticket</span><span class="text-end"><a href="{{ route('admin.tickets.show', $inquiry->ticket) }}">{{ $inquiry->ticket->number }}</a></span></li>@endif
        </ul>

        @can('update', $inquiry)
        <div class="d-flex flex-wrap gap-2 mt-3">
          @unless ($inquiry->support_ticket_id)
          <form method="POST" action="{{ route('admin.messages.convert', $inquiry) }}">@csrf<button type="submit" class="btn btn-ghost-ad"><i class="fa-solid fa-headset"></i>Make a ticket</button></form>
          @endunless
          <form method="POST" action="{{ route('admin.messages.archive', $inquiry) }}">@csrf<input type="hidden" name="archived" value="{{ $archived ? 0 : 1 }}"><button type="submit" class="btn btn-ghost-ad"><i class="fa-solid fa-box-archive"></i>{{ $archived ? 'Move to inbox' : 'Archive' }}</button></form>
          @can('delete', $inquiry)
          <form method="POST" action="{{ route('admin.messages.destroy', $inquiry) }}" data-confirm="Delete this message for good? This can’t be undone.">@csrf @method('DELETE')<button type="submit" class="btn btn-danger-ad"><i class="fa-solid fa-trash-can"></i>Delete</button></form>
          @endcan
        </div>
        @endcan
      </section>
    </div>
  </div>
@endsection
