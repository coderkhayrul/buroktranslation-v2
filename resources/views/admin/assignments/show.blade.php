@extends('layouts.admin')

@section('title', 'Assignment '.$assignment->order->number)

@php
    $tz = config('app.display_timezone', 'UTC');
    $a = $assignment;
    $S = \App\Enums\AssignmentStatus::class;
    $fileTypes = implode(',', array_map(fn ($e) => '.'.$e, array_keys(config('documents.types'))));
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => $a->order->number.' · '.$a->pairLabel(),
      'sub' => 'Assigned to '.$a->linguist->fullName().' by '.($a->assignedBy?->name ?? 'an admin').' on '.$a->created_at->timezone($tz)->format('M j, Y'),
      'crumbs' => ['Linguists' => route('admin.linguists.index'), 'Assignments' => route('admin.assignments.index'), $a->order->number => null],
  ])

  @include('admin.partials.flash', ['keys' => ['assignment', 'files']])

  <div class="row g-3">
    <div class="col-lg-7">
      <section class="ad-card h-auto" aria-labelledby="asDetails">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="asDetails">Assignment</h2>
          <span class="status {{ $a->status->badge() }}"><i class="fa-solid {{ $a->status->icon() }}"></i>{{ $a->status->label() }}</span>
        </div>
        <ul class="sys-list list-unstyled">
          <li><span>Order</span><span class="text-end">{{ $a->order->number }}<small class="d-block muted">{{ $a->order->customer_name }} · {{ $a->order->service_type->label() }}</small></span></li>
          <li><span>Linguist</span><span class="text-end">@can('view', $a->linguist)<a href="{{ route('admin.linguists.show', $a->linguist) }}">{{ $a->linguist->fullName() }}</a>@else{{ $a->linguist->fullName() }}@endcan</span></li>
          <li><span>Work</span><span class="text-end">{{ number_format($a->units) }} {{ \Illuminate\Support\Str::plural($a->unit, $a->units) }} at {{ \App\Services\Pricing\Money::displayRate($a->rate_micros) }}/{{ $a->unit }}</span></li>
          <li><span>Pay</span><span class="text-end"><strong>{{ \App\Services\Pricing\Money::display($a->payout_cents) }}</strong>@if ($a->payout)<small class="d-block muted">On payout <a href="{{ route('admin.linguist-payouts.show', $a->payout) }}">{{ $a->payout->reference }}</a> ({{ $a->payout->status->label() }})</small>@endif</span></li>
          <li><span>Deadline</span><span class="text-end {{ $a->isOverdue() ? 'text-danger' : '' }}">{{ $a->due_at->timezone($tz)->format('M j, Y g:i A') }}@if ($a->isOverdue())<small class="d-block">Overdue</small>@endif</span></li>
          @foreach (['accepted_at' => 'Accepted', 'started_at' => 'Started', 'delivered_at' => 'Delivered', 'completed_at' => 'Completed'] as $col => $label)
            @if ($a->{$col})<li><span>{{ $label }}</span><span class="text-end">{{ $a->{$col}->timezone($tz)->format('M j, Y g:i A') }}</span></li>@endif
          @endforeach
          @if ($a->decline_reason)<li><span>{{ $a->status === $S::Declined ? 'Declined because' : 'Cancelled because' }}</span><span class="text-end">{{ $a->decline_reason }}</span></li>@endif
        </ul>
        @if ($a->instructions)
          <h3 class="h6 mt-4">Instructions</h3>
          <p class="mb-0" style="white-space: pre-line;">{{ $a->instructions }}</p>
        @endif
      </section>

      <section class="ad-card h-auto mt-3" aria-labelledby="asDelivered">
        <div class="ad-card-head p-0 mb-3"><h2 id="asDelivered">Delivered files</h2></div>
        @include('admin.assignments.partials.file-list', ['files' => $deliveredFiles, 'empty' => 'Nothing uploaded yet.'])
        @if ($a->status === $S::Delivered)
          @can('manage', $a)
          <div class="d-flex flex-wrap gap-2 mt-3">
            <form method="POST" action="{{ route('admin.assignments.complete', $a) }}" data-confirm="Approve this delivery? The job is added to the linguist's earnings.">
              @csrf
              <button type="submit" class="btn btn-brand"><i class="fa-solid fa-circle-check"></i>Approve delivery</button>
            </form>
          </div>
          <form method="POST" action="{{ route('admin.assignments.revision', $a) }}" class="ad-form mt-3" novalidate>
            @csrf
            <label class="form-label" for="rev_body">Request a revision</label>
            <textarea class="form-control @error('body') is-invalid @enderror" id="rev_body" name="body" rows="3" maxlength="2000" placeholder="What needs to change?">{{ old('body') }}</textarea>
            @error('body')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            <div class="form-check mt-2">
              <input class="form-check-input" type="checkbox" name="from_customer" value="1" id="rev_customer">
              <label class="form-check-label" for="rev_customer">This came from the customer</label>
            </div>
            <div class="ad-form-actions"><button type="submit" class="btn btn-ghost-ad"><i class="fa-solid fa-rotate-left"></i>Send back for revision</button></div>
          </form>
          @endcan
        @endif
      </section>

      <section class="ad-card h-auto mt-3" aria-labelledby="asNotes">
        <div class="ad-card-head p-0 mb-3"><h2 id="asNotes">Notes and revisions</h2></div>
        @forelse ($a->notes as $note)
          <div class="mb-3 pb-3 border-bottom">
            <div class="d-flex justify-content-between gap-2">
              <strong>{{ $note->authorLabel() }}@if ($note->is_revision) <span class="status s-late ms-1">Revision</span>@endif</strong>
              <small class="muted">{{ $note->created_at->timezone($tz)->format('M j, g:i A') }}</small>
            </div>
            <p class="mb-0 mt-1" style="white-space: pre-line;">{{ $note->body }}</p>
          </div>
        @empty
          <p class="muted">No notes yet.</p>
        @endforelse
        @if ($a->status->isActive())
          @can('manage', $a)
          <form method="POST" action="{{ route('admin.assignments.notes', $a) }}" class="ad-form" novalidate>
            @csrf
            <label class="form-label" for="note_body">Add a note for the linguist</label>
            <textarea class="form-control" id="note_body" name="body" rows="2" maxlength="2000" required></textarea>
            <div class="form-check mt-2">
              <input class="form-check-input" type="checkbox" name="from_customer" value="1" id="note_customer">
              <label class="form-check-label" for="note_customer">From the customer</label>
            </div>
            <div class="ad-form-actions"><button type="submit" class="btn btn-ghost-ad"><i class="fa-solid fa-comment"></i>Add note</button></div>
          </form>
          @endcan
        @endif
      </section>
    </div>

    <div class="col-lg-5">
      <section class="ad-card h-auto" aria-labelledby="asSource">
        <div class="ad-card-head p-0 mb-3"><h2 id="asSource">Source files</h2></div>
        @include('admin.assignments.partials.file-list', ['files' => $sourceFiles, 'empty' => 'No source files yet. The linguist can\'t start without them.'])
        @if ($a->status->isActive())
          @can('manage', $a)
          <form method="POST" action="{{ route('admin.assignments.files', $a) }}" enctype="multipart/form-data" class="ad-form mt-3" novalidate data-busy>
            @csrf
            <label class="form-label" for="add_files">Add source files</label>
            <input type="file" class="form-control" name="source_files[]" id="add_files" multiple accept="{{ $fileTypes }}" required>
            @error('source_files')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            @foreach ($errors->get('source_files.*') as $messages)<div class="invalid-feedback d-block">{{ $messages[0] }}</div>@break @endforeach
            <div class="ad-form-actions"><button type="submit" class="btn btn-ghost-ad"><i class="fa-solid fa-upload"></i>Upload</button></div>
          </form>
          @endcan
        @endif
      </section>

      @if ($a->status->isActive())
        @can('manage', $a)
        <section class="ad-card h-auto mt-3" aria-labelledby="asCancel">
          <div class="ad-card-head p-0 mb-1"><h2 id="asCancel">Cancel assignment</h2></div>
          <p class="ad-card-sub mb-3">The linguist loses access to the files. Nothing is paid.</p>
          <form method="POST" action="{{ route('admin.assignments.cancel', $a) }}" class="ad-form" novalidate data-confirm="Cancel this assignment?">
            @csrf
            <label class="form-label" for="cancel_body">Reason</label>
            <input type="text" class="form-control" id="cancel_body" name="body" maxlength="500" required>
            <div class="ad-form-actions"><button type="submit" class="btn btn-danger-ad"><i class="fa-solid fa-ban"></i>Cancel assignment</button></div>
          </form>
        </section>
        @endcan
      @endif
    </div>
  </div>
@endsection
