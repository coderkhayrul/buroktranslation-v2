@extends('layouts.admin')

@section('title', 'Application '.$application->reference)

@php $tz = config('app.display_timezone', 'UTC'); @endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => $application->full_name,
      'sub' => 'Application '.$application->reference.' · '.$application->created_at->timezone($tz)->format('M j, Y g:i A'),
      'crumbs' => ['Linguists' => route('admin.linguists.index'), 'Applications' => route('admin.linguist-applications.index'), $application->reference => null],
  ])

  @include('admin.partials.flash', ['keys' => ['application']])

  <div class="row g-3">
    <div class="col-lg-7">
      <section class="ad-card h-auto" aria-labelledby="apDetails">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="apDetails">Applicant</h2>
          <span class="status {{ $application->status->badge() }}">{{ $application->status->label() }}</span>
        </div>
        <ul class="sys-list list-unstyled">
          <li><span>Email</span><span class="text-end"><a href="mailto:{{ $application->email }}">{{ $application->email }}</a></span></li>
          <li><span>Phone</span><span class="text-end">{{ $application->phone ?? '—' }}</span></li>
          <li><span>Country</span><span class="text-end">{{ $application->country }}</span></li>
          <li><span>Language pairs</span><span class="text-end">{!! $application->pairLabels()->map(fn ($l) => e($l))->implode('<br>') !!}</span></li>
          <li><span>Experience</span><span class="text-end">{{ $application->experience->label() }}</span></li>
          <li><span>Hours per week</span><span class="text-end">{{ $application->weekly_hours }}</span></li>
          <li><span>Specializations</span><span class="text-end">{{ \App\Enums\Specialization::labels($application->specializations) ?: '—' }}</span></li>
          <li><span>Certifications</span><span class="text-end">{{ $application->certifications ?: '—' }}</span></li>
          <li><span>Portfolio</span><span class="text-end">@if ($application->portfolio_url)<a href="{{ $application->portfolio_url }}" target="_blank" rel="noopener noreferrer nofollow">{{ \Illuminate\Support\Str::limit($application->portfolio_url, 48) }} <i class="fa-solid fa-arrow-up-right-from-square fa-xs"></i></a>@else — @endif</span></li>
          <li><span>CV</span><span class="text-end"><a href="{{ route('admin.linguist-applications.cv', $application) }}" class="btn btn-ghost-ad btn-sm"><i class="fa-solid fa-download"></i>{{ $application->cv_name }}</a></span></li>
        </ul>
        @if ($application->note)
          <h3 class="h6 mt-4">Note from the applicant</h3>
          <p class="mb-0" style="white-space: pre-line;">{{ $application->note }}</p>
        @endif
      </section>
    </div>

    <div class="col-lg-5">
      @if ($application->status === \App\Enums\LinguistApplicationStatus::Pending)
        @can('decide', $application)
        <section class="ad-card h-auto" aria-labelledby="apApprove">
          <div class="ad-card-head p-0 mb-1"><h2 id="apApprove">Approve</h2></div>
          <p class="ad-card-sub mb-3">Creates the linguist account and emails {{ $application->splitName()[0] }} a link to choose a password. You set rates and capacity next.</p>
          <form method="POST" action="{{ route('admin.linguist-applications.approve', $application) }}" class="ad-form" novalidate data-busy>
            @csrf
            <div class="row g-3">@include('admin.settings.partials.field', ['name' => 'note', 'id' => 'approve_note', 'label' => 'Note for the team', 'optional' => true, 'col' => 'col-12', 'attrs' => ['maxlength' => 1000]])</div>
            <div class="ad-form-actions"><button type="submit" class="btn btn-brand"><i class="fa-solid fa-user-check"></i>Approve and email</button></div>
          </form>
        </section>

        <section class="ad-card h-auto mt-3" aria-labelledby="apReject">
          <div class="ad-card-head p-0 mb-1"><h2 id="apReject">Reject</h2></div>
          <p class="ad-card-sub mb-3">The reason stays with the team. The email only says the application wasn't accepted.</p>
          <form method="POST" action="{{ route('admin.linguist-applications.reject', $application) }}" class="ad-form" novalidate data-confirm="Reject this application?">
            @csrf
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label" for="reject_note">Reason</label>
                <textarea class="form-control @error('note') is-invalid @enderror" id="reject_note" name="note" rows="3" maxlength="1000" required>{{ old('note') }}</textarea>
                @error('note')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
              </div>
              <div class="col-12">
                <div class="form-check">
                  <input type="hidden" name="notify" value="0">
                  <input class="form-check-input" type="checkbox" name="notify" value="1" id="reject_notify" @checked(old('notify', true))>
                  <label class="form-check-label" for="reject_notify">Email the applicant</label>
                </div>
              </div>
            </div>
            <div class="ad-form-actions"><button type="submit" class="btn btn-danger-ad"><i class="fa-solid fa-user-xmark"></i>Reject</button></div>
          </form>
        </section>
        @else
        <section class="ad-card h-auto"><p class="mb-0 muted">Waiting for a decision. You can view it but not approve or reject it.</p></section>
        @endcan
      @else
        <section class="ad-card h-auto" aria-labelledby="apDecision">
          <div class="ad-card-head p-0 mb-3"><h2 id="apDecision">Decision</h2></div>
          <ul class="sys-list list-unstyled">
            <li><span>Result</span><span class="text-end"><span class="status {{ $application->status->badge() }}">{{ $application->status->label() }}</span></span></li>
            <li><span>By</span><span class="text-end">{{ $application->reviewer?->name ?? '—' }}</span></li>
            <li><span>On</span><span class="text-end">{{ $application->reviewed_at?->timezone($tz)->format('M j, Y g:i A') ?? '—' }}</span></li>
            @if ($application->decision_note)<li><span>Note</span><span class="text-end">{{ $application->decision_note }}</span></li>@endif
            @if ($application->linguist)<li><span>Account</span><span class="text-end"><a href="{{ route('admin.linguists.show', $application->linguist) }}">{{ $application->linguist->fullName() }}</a></span></li>@endif
          </ul>
        </section>
      @endif
    </div>
  </div>
@endsection
