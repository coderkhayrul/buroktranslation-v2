@extends('layouts.account')

@section('title', 'Join '.$invitation->businessAccount->name.' | Burok Translation')

@section('account')
@php
  $account = $invitation->businessAccount;
  $emailMatches = mb_strtolower($customer->email) === mb_strtolower($invitation->email);
@endphp
<div class="acc-head">
  <div>
    <h1>Join {{ $account->name }}</h1>
    <p>{{ $invitation->invitedBy?->fullName() ?? 'Your company' }} invited you to their business account as {{ $invitation->role->label() }}.</p>
  </div>
</div>

<section class="acc-card" aria-labelledby="joinWhat">
  <div class="acc-card-head"><h2 id="joinWhat">What changes when you join</h2></div>
  <ul class="list-unstyled d-grid gap-2 mb-3">
    <li><i class="fa-solid fa-check text-success me-2"></i>Orders you place use {{ $account->name }}'s prices{{ $account->canOrderOnAccount() ? ' and can go on the monthly invoice' : '' }}.</li>
    <li><i class="fa-solid fa-check text-success me-2"></i>{{ $invitation->role->description() }}</li>
    <li><i class="fa-solid fa-check text-success me-2"></i>Your earlier orders stay yours. You can leave the team at any time.</li>
  </ul>

  @if ($customer->business_account_id === $account->id)
    <div class="acc-note"><i class="fa-solid fa-circle-check"></i><p>You're already on this team. <a href="{{ route('account.profile') }}">Go to Profile &amp; team</a></p></div>
  @elseif (! $invitation->isOpen())
    <div class="acc-note is-bad"><i class="fa-solid fa-clock"></i><p>This invitation has expired or was already used. Ask {{ $invitation->invitedBy?->fullName() ?? 'your company' }} to send a new one.</p></div>
  @elseif (! $emailMatches)
    <div class="acc-note is-bad"><i class="fa-solid fa-circle-exclamation"></i><p>This invitation was sent to another email address. Log in with that email to accept it.</p></div>
  @elseif ($customer->business_account_id !== null && $customer->business_account_id !== $account->id)
    <div class="acc-note is-warn"><i class="fa-solid fa-circle-exclamation"></i><p>You already belong to {{ $customer->businessAccount->name }}. Leave that team first (Profile &amp; team) to join this one.</p></div>
  @else
    <form method="POST" action="{{ route('account.team.join.accept', $token) }}">
      @csrf
      <button type="submit" class="btn btn-brand btn-lg"><i class="fa-solid fa-user-plus"></i> Join {{ $account->name }}</button>
      <a href="{{ route('account.dashboard') }}" class="btn btn-ghost">Not now</a>
    </form>
  @endif
</section>
@endsection
