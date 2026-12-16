@extends('layouts.account')

@section('title', ($account ? 'Profile & Team' : 'Profile & Security').' | Burok Translation')

@section('account')
@php
  use App\Enums\TeamRole;
  use App\Services\Pricing\Money;
  $tz = config('app.display_timezone', 'UTC');
  $seatsUsed = $account?->seatsUsed() ?? 0;
@endphp

<div class="acc-head">
  <div>
    <h1>{{ $account ? 'Profile & team' : 'Profile & security' }}</h1>
    <p>Your details, where we send printed copies, and your password.</p>
  </div>
</div>

<div class="row g-4">
  <div class="col-xl-7">
    {{-- Personal details --}}
    <section class="acc-card" aria-labelledby="personal">
      <div class="acc-card-head"><div><h2 id="personal">Personal details</h2><p>Signed in as {{ $customer->email }}.</p></div></div>
      <form method="POST" action="{{ route('account.profile.update') }}" class="acc-form" novalidate>
        @csrf
        @method('PUT')
        <div class="row g-3">
          @include('account.partials.input', ['name' => 'first_name', 'label' => 'First name', 'value' => $customer->first_name, 'attrs' => 'required maxlength="100" autocomplete="given-name"'])
          @include('account.partials.input', ['name' => 'last_name', 'label' => 'Last name', 'value' => $customer->last_name, 'attrs' => 'required maxlength="100" autocomplete="family-name"'])
          @include('account.partials.input', ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'value' => $customer->phone, 'optional' => true, 'hint' => 'For text updates on your orders.', 'attrs' => 'maxlength="30" autocomplete="tel"'])
          <div class="col-md-6 d-flex align-items-end">
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" name="newsletter_opt_in" value="1" id="newsletter" @checked(old('newsletter_opt_in', $customer->newsletter_opt_in))>
              <label class="form-check-label" for="newsletter">Send me occasional news and offers</label>
            </div>
          </div>
        </div>
        <div class="acc-form-actions"><button type="submit" class="btn btn-brand">Save details</button></div>
      </form>
    </section>

    {{-- Shipping --}}
    <section class="acc-card" aria-labelledby="shippingAddr">
      <div class="acc-card-head"><div><h2 id="shippingAddr">Shipping address</h2><p>Filled in for you when you order a printed copy.</p></div></div>
      <form method="POST" action="{{ route('account.profile.shipping') }}" class="acc-form" novalidate>
        @csrf
        @method('PUT')
        <div class="row g-3">
          @include('account.partials.input', ['name' => 'ship_address_line', 'label' => 'Street address', 'col' => 'col-12', 'value' => $customer->ship_address_line, 'attrs' => 'maxlength="190" autocomplete="street-address"'])
          @include('account.partials.input', ['name' => 'ship_city', 'label' => 'City', 'col' => 'col-md-5', 'value' => $customer->ship_city, 'attrs' => 'maxlength="100" autocomplete="address-level2"'])
          @include('account.partials.input', ['name' => 'ship_postal_code', 'label' => 'Postal code', 'col' => 'col-md-3', 'value' => $customer->ship_postal_code, 'attrs' => 'maxlength="30" autocomplete="postal-code"'])
          @include('account.partials.input', ['name' => 'ship_country', 'label' => 'Country', 'col' => 'col-md-4', 'value' => $customer->ship_country, 'attrs' => 'maxlength="100" autocomplete="country-name"'])
        </div>
        <div class="acc-form-actions"><button type="submit" class="btn btn-brand">Save address</button></div>
      </form>
    </section>

    {{-- Company (business) --}}
    @if ($account)
    <section class="acc-card" aria-labelledby="company">
      <div class="acc-card-head">
        <div><h2 id="company">Company</h2><p>Printed on your invoices.</p></div>
        <span class="acc-pill {{ $account->isActive() ? 'is-done' : 'is-bad' }}">{{ $account->status->label() }}</span>
      </div>
      @if ($isOwner)
      <form method="POST" action="{{ route('account.team.company') }}" class="acc-form" novalidate>
        @csrf
        @method('PUT')
        <div class="row g-3">
          @include('account.partials.input', ['name' => 'name', 'id' => 'co_name', 'bag' => 'company', 'label' => 'Company name', 'value' => $account->name, 'attrs' => 'required maxlength="150" autocomplete="organization"'])
          @include('account.partials.input', ['name' => 'billing_email', 'id' => 'co_email', 'bag' => 'company', 'label' => 'Billing email', 'type' => 'email', 'value' => $account->billing_email, 'hint' => 'Invoices are sent here.', 'attrs' => 'required maxlength="190"'])
          @include('account.partials.input', ['name' => 'phone', 'id' => 'co_phone', 'bag' => 'company', 'label' => 'Phone', 'type' => 'tel', 'value' => $account->phone, 'optional' => true, 'attrs' => 'maxlength="40"'])
          @include('account.partials.input', ['name' => 'tax_id', 'id' => 'co_tax', 'bag' => 'company', 'label' => 'Tax ID / VAT', 'value' => $account->tax_id, 'optional' => true, 'attrs' => 'maxlength="60"'])
          @include('account.partials.input', ['name' => 'address_line', 'id' => 'co_addr', 'bag' => 'company', 'label' => 'Address', 'col' => 'col-12', 'value' => $account->address_line, 'optional' => true, 'attrs' => 'maxlength="190"'])
          @include('account.partials.input', ['name' => 'city', 'id' => 'co_city', 'bag' => 'company', 'label' => 'City', 'col' => 'col-md-5', 'value' => $account->city, 'optional' => true, 'attrs' => 'maxlength="100"'])
          @include('account.partials.input', ['name' => 'postal_code', 'id' => 'co_zip', 'bag' => 'company', 'label' => 'Postal code', 'col' => 'col-md-3', 'value' => $account->postal_code, 'optional' => true, 'attrs' => 'maxlength="30"'])
          @include('account.partials.input', ['name' => 'country', 'id' => 'co_country', 'bag' => 'company', 'label' => 'Country', 'col' => 'col-md-4', 'value' => $account->country, 'optional' => true, 'attrs' => 'maxlength="100"'])
        </div>
        <div class="acc-form-actions"><button type="submit" class="btn btn-brand">Save company</button></div>
      </form>
      @else
      <dl class="acc-dl">
        <div><dt>Company</dt><dd>{{ $account->name }}</dd></div>
        <div><dt>Billing email</dt><dd>{{ $account->billing_email }}</dd></div>
        @if ($account->tax_id)<div><dt>Tax ID</dt><dd>{{ $account->tax_id }}</dd></div>@endif
      </dl>
      <p class="small text-muted mt-2 mb-0">Only the account owner can change the company details.</p>
      @endif
    </section>
    @endif

    {{-- Password --}}
    <section class="acc-card" aria-labelledby="security">
      <div class="acc-card-head"><div><h2 id="security">Password</h2><p>You'll stay signed in here. Other devices will need the new password.</p></div></div>
      <form method="POST" action="{{ route('account.profile.password') }}" class="acc-form" novalidate>
        @csrf
        @method('PUT')
        <div class="row g-3">
          @include('account.partials.input', ['name' => 'current_password', 'label' => 'Current password', 'type' => 'password', 'col' => 'col-12', 'attrs' => 'required autocomplete="current-password"'])
          @include('account.partials.input', ['name' => 'password', 'label' => 'New password', 'type' => 'password', 'hint' => 'At least 8 characters.', 'attrs' => 'required autocomplete="new-password"'])
          @include('account.partials.input', ['name' => 'password_confirmation', 'label' => 'Repeat new password', 'type' => 'password', 'attrs' => 'required autocomplete="new-password"'])
        </div>
        <div class="acc-form-actions"><button type="submit" class="btn btn-brand"><i class="fa-solid fa-lock"></i> Change password</button></div>
      </form>
    </section>
  </div>

  <div class="col-xl-5">
    @if ($account)
    {{-- Business terms --}}
    <section class="acc-card" aria-labelledby="terms">
      <div class="acc-card-head"><h2 id="terms">Your business terms</h2></div>
      <dl class="acc-dl">
        <div><dt>Certified translation</dt><dd>{{ $account->page_rate_cents !== null ? Money::display($account->page_rate_cents).' / page' : 'Standard price' }}</dd></div>
        <div><dt>Standard translation</dt><dd>{{ $account->word_rate_micros !== null ? Money::displayRate($account->word_rate_micros).' / word' : 'Standard price' }}</dd></div>
        <div><dt>Billing</dt><dd>{{ $account->canOrderOnAccount() ? 'Monthly invoice, Net-'.$account->net_terms_days : 'Pay per order' }}</dd></div>
      </dl>
      <p class="small text-muted mt-2 mb-0">Need volume pricing or monthly billing? <a href="{{ url('/contact') }}">Talk to us</a>.</p>
    </section>

    {{-- Team --}}
    <section class="acc-card" aria-labelledby="team">
      <div class="acc-card-head">
        <div><h2 id="team">Team</h2><p>{{ $seatsUsed }} of {{ $account->seat_limit }} seats used</p></div>
      </div>
      <div class="acc-seats" aria-hidden="true"><span style="width: {{ min(100, (int) round($seatsUsed / max(1, $account->seat_limit) * 100)) }}%"></span></div>

      <div class="mt-2">
        @foreach ($account->members as $member)
        <div class="acc-member">
          <span class="acc-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) $member->first_name, 0, 1).mb_substr((string) $member->last_name, 0, 1)) }}</span>
          <div class="acc-member-info">
            <strong>{{ $member->fullName() }}@if ($member->is($customer)) <span class="text-muted fw-normal">(you)</span>@endif</strong>
            <small>{{ $member->email }} · {{ $member->team_role?->label() }}</small>
          </div>
          @if ($canManageTeam && $member->team_role !== TeamRole::Owner && ! $member->is($customer))
          <div class="acc-member-actions">
            <form method="POST" action="{{ route('account.team.role', $member) }}">
              @csrf
              @method('PATCH')
              <label class="visually-hidden" for="role{{ $member->id }}">Role for {{ $member->fullName() }}</label>
              <select class="form-select" name="role" id="role{{ $member->id }}" data-autosubmit>
                @foreach (TeamRole::invitable() as $role)
                  <option value="{{ $role->value }}" @selected($member->team_role === $role)>{{ $role->label() }}</option>
                @endforeach
              </select>
            </form>
            <form method="POST" action="{{ route('account.team.remove', $member) }}" data-confirm="Remove {{ $member->fullName() }} from {{ $account->name }}? Their orders stay with the company.">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-danger-acc btn-sm-acc" aria-label="Remove {{ $member->fullName() }}"><i class="fa-solid fa-user-minus"></i></button>
            </form>
          </div>
          @endif
        </div>
        @endforeach

        @foreach ($account->pendingInvitations as $invitation)
        <div class="acc-member">
          <span class="acc-avatar is-pending" aria-hidden="true"><i class="fa-regular fa-envelope"></i></span>
          <div class="acc-member-info">
            <strong>{{ $invitation->email }}</strong>
            <small>Invited as {{ $invitation->role->label() }} · expires {{ $invitation->expires_at->timezone($tz)->format('M j') }}</small>
          </div>
          @if ($canManageTeam)
          <form method="POST" action="{{ route('account.team.invitations.destroy', $invitation) }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-ghost btn-sm-acc">Cancel</button>
          </form>
          @endif
        </div>
        @endforeach
      </div>

      @if ($canManageTeam)
        @if (! $account->isActive())
          <div class="acc-note is-warn mt-3 mb-0"><i class="fa-solid fa-circle-exclamation"></i><p>Invitations are paused while the business account is suspended.</p></div>
        @elseif ($seatsUsed >= $account->seat_limit)
          <div class="acc-note mt-3 mb-0"><i class="fa-solid fa-users"></i><p>All seats are in use. <a href="{{ url('/contact') }}">Contact us</a> for more seats.</p></div>
        @else
          <form method="POST" action="{{ route('account.team.invite') }}" class="acc-form mt-3" novalidate>
            @csrf
            <h3 class="h6">Invite a teammate</h3>
            <div class="row g-2">
              <div class="col-sm-7">
                <label class="visually-hidden" for="inviteEmail">Email</label>
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="inviteEmail" name="email" value="{{ old('email') }}" placeholder="name@company.com" required maxlength="190">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-sm-5">
                <label class="visually-hidden" for="inviteRole">Role</label>
                <select class="form-select" id="inviteRole" name="role">
                  @foreach (TeamRole::invitable() as $role)
                    <option value="{{ $role->value }}" @selected(old('role', TeamRole::Member->value) === $role->value)>{{ $role->label() }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="form-text">Admins see all team orders and invoices; members see only their own.</div>
            <div class="acc-form-actions"><button type="submit" class="btn btn-brand"><i class="fa-solid fa-paper-plane"></i> Send invitation</button></div>
          </form>
        @endif
      @endif

      @if ($customer->team_role !== TeamRole::Owner)
        <form method="POST" action="{{ route('account.team.leave') }}" class="mt-3" data-confirm="Leave {{ $account->name }}? Your account becomes a personal account and new orders use standard prices.">
          @csrf
          <button type="submit" class="btn btn-ghost btn-sm-acc text-danger"><i class="fa-solid fa-arrow-right-from-bracket"></i> Leave the team</button>
        </form>
      @endif
    </section>
    @else
    @feature('business_accounts') {{-- switched off: config/features.php --}}
    <section class="acc-card" aria-labelledby="bizCta">
      <div class="acc-card-head"><h2 id="bizCta">Ordering for a company?</h2></div>
      <p class="text-muted">Business accounts get one monthly invoice, volume prices and team seats so colleagues can order too.</p>
      <a href="{{ url('/contact') }}" class="btn btn-outline-ink">Ask about a business account</a>
    </section>
    @endfeature
    @endif
  </div>
</div>
@endsection
