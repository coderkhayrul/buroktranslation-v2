@extends('layouts.linguist')

@section('title', $assignment->order->number)

@php
    $a = $assignment;
    $S = \App\Enums\AssignmentStatus::class;
    $tz = config('app.display_timezone', 'UTC');
    $certified = $a->order->service_type === \App\Enums\ServiceType::Certified;
    $accept = implode(',', array_map(fn ($e) => '.'.$e, array_keys(config('linguists.delivery_types'))));
    $hasTranslation = $deliveredFiles->contains(fn ($f) => $f->kind === \App\Enums\OrderFileKind::Translation);
    $hasCertificate = $deliveredFiles->contains(fn ($f) => $f->kind === \App\Enums\OrderFileKind::Certificate);
    $canDeliver = $a->status->acceptsUploads() && $hasTranslation && (! $certified || $hasCertificate);
@endphp

@section('content')
  @include('linguist.partials.page-head', [
      'title' => $a->order->number.' · '.$a->pairLabel(),
      'sub' => $a->order->service_type->label().' · '.number_format($a->units).' '.\Illuminate\Support\Str::plural($a->unit, $a->units),
      'crumbs' => ['Assignments' => route('linguist.assignments.index'), $a->order->number => null],
  ])

  @include('admin.partials.flash', ['keys' => ['assignment', 'file']])

  @php $revision = $a->status === $S::RevisionRequested ? $a->notes->firstWhere('is_revision', true) : null; @endphp
  @if ($revision)
    <div class="ad-flash warn mb-3"><i class="fa-solid fa-rotate-left"></i><p><strong>Revision requested{{ $revision->from_customer ? ' by the customer' : '' }}:</strong> {{ $revision->body }}</p></div>
  @endif

  <div class="row g-3">
    <div class="col-lg-7">
      {{-- Next step --}}
      <section class="ad-card h-auto" aria-labelledby="wsStep">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="wsStep">Next step</h2>
          <span class="status {{ $a->status->badge() }}"><i class="fa-solid {{ $a->status->icon() }}"></i>{{ $a->status->label() }}</span>
        </div>

        @switch($a->status)
          @case($S::Offered)
            <p>We'd like you to translate this order. Check the files and the deadline, then accept or decline.</p>
            <div class="d-flex flex-wrap gap-2">
              <form method="POST" action="{{ route('linguist.assignments.accept', $a) }}">
                @csrf
                <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Accept</button>
              </form>
              <button type="button" class="btn btn-ghost-ad" data-bs-toggle="collapse" data-bs-target="#declineBox" aria-expanded="{{ $errors->has('reason') ? 'true' : 'false' }}" aria-controls="declineBox"><i class="fa-solid fa-xmark"></i>Decline</button>
            </div>
            <div class="collapse @if ($errors->has('reason')) show @endif" id="declineBox">
              <form method="POST" action="{{ route('linguist.assignments.decline', $a) }}" class="ad-form mt-3" novalidate>
                @csrf
                <label class="form-label" for="decline_reason">Why can't you take it?</label>
                <input type="text" class="form-control @error('reason') is-invalid @enderror" id="decline_reason" name="reason" maxlength="500" value="{{ old('reason') }}" required>
                @error('reason')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <div class="ad-form-actions"><button type="submit" class="btn btn-danger-ad">Decline offer</button></div>
              </form>
            </div>
            @break
          @case($S::Accepted)
            <p>Download the source files, then start when you begin translating. Uploads open once you start.</p>
            <form method="POST" action="{{ route('linguist.assignments.start', $a) }}">
              @csrf
              <button type="submit" class="btn btn-brand"><i class="fa-solid fa-play"></i>Start work</button>
            </form>
            @break
          @case($S::InProgress)
          @case($S::RevisionRequested)
            <p>Upload the translated file{{ $certified ? ' and the signed translator\'s certificate' : '' }}, then deliver.</p>
            <ul class="list-unstyled mb-3">
              <li><i class="fa-solid {{ $hasTranslation ? 'fa-circle-check text-success' : 'fa-circle muted' }} me-2"></i>Translated file</li>
              @if ($certified)<li><i class="fa-solid {{ $hasCertificate ? 'fa-circle-check text-success' : 'fa-circle muted' }} me-2"></i>Signed certificate</li>@endif
            </ul>
            <form method="POST" action="{{ route('linguist.assignments.deliver', $a) }}" data-confirm="Deliver {{ $a->order->number }}? You can't change the files after delivering.">
              @csrf
              <button type="submit" class="btn btn-brand" @disabled(! $canDeliver)><i class="fa-solid fa-paper-plane"></i>Deliver</button>
            </form>
            @break
          @case($S::Delivered)
            <p class="mb-0">Delivered {{ $a->delivered_at?->timezone($tz)->format('M j, g:i A') }}. We are reviewing it. You'll see it here if a revision is needed.</p>
            @break
          @case($S::Completed)
            <p class="mb-0">Approved {{ $a->completed_at?->timezone($tz)->format('M j, Y') }}. {{ \App\Services\Pricing\Money::display($a->payout_cents) }} is in your <a href="{{ route('linguist.payouts.index') }}">earnings</a>{{ $a->payoutState() === 'paid' ? ' and has been paid' : '' }}.</p>
            @break
          @default
            <p class="mb-0">This assignment is {{ mb_strtolower($a->status->label()) }}@if ($a->decline_reason): {{ $a->decline_reason }}@endif.</p>
        @endswitch
      </section>

      {{-- Uploads --}}
      @if ($a->status->acceptsUploads() || $deliveredFiles->isNotEmpty())
      <section class="ad-card h-auto mt-3" aria-labelledby="wsFiles">
        <div class="ad-card-head p-0 mb-3"><h2 id="wsFiles">Your files</h2></div>
        @if ($deliveredFiles->isEmpty())
          <p class="muted">Nothing uploaded yet.</p>
        @else
          <ul class="sys-list list-unstyled">
            @foreach ($deliveredFiles as $file)
              <li>
                <span><i class="fa-solid {{ $file->kind->icon() }} me-1"></i>{{ $file->name }}<small class="d-block muted">{{ $file->kind->label() }} · {{ $file->sizeLabel() }}</small></span>
                <span class="text-end d-flex gap-1 justify-content-end">
                  @if ($a->status->isActive())<a href="{{ route('linguist.files.download', $file) }}" class="btn btn-ghost-ad btn-sm" aria-label="Download {{ $file->name }}"><i class="fa-solid fa-download"></i></a>@endif
                  @if ($a->status->acceptsUploads())
                  <form method="POST" action="{{ route('linguist.assignments.files.destroy', [$a, $file]) }}" data-confirm="Remove {{ $file->name }}?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-ghost-ad btn-sm" aria-label="Remove {{ $file->name }}"><i class="fa-solid fa-trash-can"></i></button>
                  </form>
                  @endif
                </span>
              </li>
            @endforeach
          </ul>
        @endif

        @if ($a->status->acceptsUploads())
        <form method="POST" action="{{ route('linguist.assignments.upload', $a) }}" enctype="multipart/form-data" class="ad-form mt-3" novalidate data-busy>
          @csrf
          <div class="row g-3 align-items-end">
            <div class="col-md-4">
              <label class="form-label" for="up_kind">File type</label>
              <select class="form-select" id="up_kind" name="kind">
                <option value="translation" @selected(old('kind') !== 'certificate')>Translated file</option>
                @if ($certified)<option value="certificate" @selected(old('kind') === 'certificate')>Signed certificate</option>@endif
              </select>
            </div>
            <div class="col-md-8">
              <label class="form-label" for="up_file">File</label>
              <input type="file" class="form-control @error('file') is-invalid @enderror" id="up_file" name="file" accept="{{ $accept }}" required>
            </div>
          </div>
          @error('file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
          <div class="form-text">PDF or Word, up to {{ (int) (config('linguists.delivery_max_kb') / 1024) }} MB.</div>
          <div class="ad-form-actions"><button type="submit" class="btn btn-ghost-ad"><i class="fa-solid fa-upload"></i>Upload</button></div>
        </form>
        @endif
      </section>
      @endif

      {{-- Notes --}}
      <section class="ad-card h-auto mt-3" aria-labelledby="wsNotes">
        <div class="ad-card-head p-0 mb-3"><h2 id="wsNotes">Notes from our team</h2></div>
        @forelse ($a->notes as $note)
          <div class="mb-3 pb-3 border-bottom">
            <div class="d-flex justify-content-between gap-2">
              <strong>{{ $note->from_customer ? 'From the customer' : 'Burok team' }}@if ($note->is_revision) <span class="status s-late ms-1">Revision</span>@endif</strong>
              <small class="muted">{{ $note->created_at->timezone($tz)->format('M j, g:i A') }}</small>
            </div>
            <p class="mb-0 mt-1" style="white-space: pre-line;">{{ $note->body }}</p>
          </div>
        @empty
          <p class="muted mb-0">No notes yet.</p>
        @endforelse
      </section>
    </div>

    <div class="col-lg-5">
      <section class="ad-card h-auto" aria-labelledby="wsDetails">
        <div class="ad-card-head p-0 mb-3"><h2 id="wsDetails">Details</h2></div>
        <ul class="sys-list list-unstyled">
          <li><span>Deadline</span><span class="text-end">@include('linguist.partials.due', ['assignment' => $a])</span></li>
          <li><span>Work</span><span class="text-end">{{ number_format($a->units) }} {{ \Illuminate\Support\Str::plural($a->unit, $a->units) }} at {{ \App\Services\Pricing\Money::displayRate($a->rate_micros) }}/{{ $a->unit }}</span></li>
          <li><span>You earn</span><span class="text-end"><strong>{{ \App\Services\Pricing\Money::display($a->payout_cents) }}</strong></span></li>
          <li><span>Type</span><span class="text-end">{{ $a->order->service_type->label() }}</span></li>
        </ul>
        @if ($a->instructions)
          <h3 class="h6 mt-4">Instructions</h3>
          <p class="mb-0" style="white-space: pre-line;">{{ $a->instructions }}</p>
        @endif
      </section>

      <section class="ad-card h-auto mt-3" aria-labelledby="wsSource">
        <div class="ad-card-head p-0 mb-3"><h2 id="wsSource">Source files</h2></div>
        @if (! $a->status->isActive())
          <p class="muted mb-0">Source files are only available while the assignment is open.</p>
        @elseif ($sourceFiles->isEmpty())
          <p class="muted mb-0">No source files yet. We'll add them shortly.</p>
        @else
          <ul class="sys-list list-unstyled">
            @foreach ($sourceFiles as $file)
              <li>
                <span><i class="fa-solid {{ $file->kind->icon() }} me-1"></i>{{ $file->name }}<small class="d-block muted">{{ $file->sizeLabel() }}</small></span>
                <span class="text-end"><a href="{{ route('linguist.files.download', $file) }}" class="btn btn-ghost-ad btn-sm"><i class="fa-solid fa-download"></i>Download</a></span>
              </li>
            @endforeach
          </ul>
          <p class="form-text mb-0 mt-2"><i class="fa-solid fa-lock"></i> Confidential. Don't share or keep copies after delivery.</p>
        @endif
      </section>
    </div>
  </div>
@endsection
