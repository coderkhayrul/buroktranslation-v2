@extends('layouts.admin')

@section('title', 'Account settings')

@php
    $tz = $admin->displayTimezone();
    $when = fn ($date) => $date?->timezone($tz)->format('M j, Y g:i A');
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Account settings',
      'sub' => 'Your own details, password and sign-in security.',
      'crumbs' => ['My profile' => route('admin.profile.show'), 'Account settings' => null],
  ])

  <div class="row g-3 g-xl-4">
    <div class="col-xl-8">
      <section class="ad-card h-auto" aria-labelledby="stProfile">
        <div class="ad-card-head p-0 mb-3"><h2 id="stProfile">Profile</h2></div>
        <form method="POST" action="{{ route('admin.account.profile.update') }}" enctype="multipart/form-data" class="ad-form" novalidate>
          @csrf
          @method('PUT')

          <div class="ad-form-section">
            <h3>Photo</h3>
            <p>Shown in the top bar. PNG, JPG or WebP, up to 1 MB.</p>
            <div class="d-flex align-items-center gap-3 flex-wrap">
              @include('admin.profile.partials.avatar', ['admin' => $admin, 'size' => 'xl', 'px' => 88, 'alt' => $admin->name])
              <div class="flex-grow-1">
                <input type="file" class="form-control @error('avatar') is-invalid @enderror" id="f_avatar" name="avatar" accept="image/png,image/jpeg,image/webp" aria-label="Upload a photo" @error('avatar') aria-invalid="true" aria-describedby="f_avatar_error" @enderror>
                @error('avatar')<div class="invalid-feedback d-block" id="f_avatar_error">{{ $message }}</div>@enderror
                @if ($admin->avatar_path)
                <div class="form-check mt-2">
                  <input class="form-check-input" type="checkbox" id="f_remove_avatar" name="remove_avatar" value="1" @checked(old('remove_avatar'))>
                  <label class="form-check-label" for="f_remove_avatar">Remove my photo and show my initials</label>
                </div>
                @endif
              </div>
            </div>
          </div>

          <div class="ad-form-section">
            <h3>Details</h3>
            <p>Your name appears on notes, replies and the activity log.</p>
            <div class="row g-3">
              @include('admin.settings.partials.field', ['name' => 'name', 'label' => 'Full name', 'value' => $admin->name, 'attrs' => ['maxlength' => 120, 'required' => 'required', 'autocomplete' => 'name']])
              @include('admin.settings.partials.field', ['name' => 'job_title', 'label' => 'Job title', 'value' => $admin->job_title, 'optional' => true, 'attrs' => ['maxlength' => 80, 'autocomplete' => 'organization-title']])
              @include('admin.settings.partials.field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $admin->email, 'hint' => 'You sign in with this email.', 'attrs' => ['maxlength' => 255, 'required' => 'required', 'autocomplete' => 'email']])
              @include('admin.settings.partials.field', ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'value' => $admin->phone, 'optional' => true, 'attrs' => ['maxlength' => 30, 'autocomplete' => 'tel']])
              <div class="col-12">
                <label class="form-label" for="f_bio">About you<span class="opt">optional</span><span class="char-count" data-count-for="f_bio" data-max="500"></span></label>
                <textarea class="form-control @error('bio') is-invalid @enderror" id="f_bio" name="bio" rows="3" maxlength="500" @error('bio') aria-invalid="true" aria-describedby="f_bio_error" @enderror>{{ old('bio', $admin->bio) }}</textarea>
                @error('bio')<div class="invalid-feedback d-block" id="f_bio_error">{{ $message }}</div>@enderror
              </div>
            </div>
          </div>

          <div class="ad-form-section">
            <h3>Preferences</h3>
            <p>Dates and times across the admin panel show in this timezone.</p>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" for="f_timezone">Timezone</label>
                <select class="form-select @error('timezone') is-invalid @enderror" id="f_timezone" name="timezone" @error('timezone') aria-invalid="true" aria-describedby="f_timezone_error" @enderror>
                  <option value="">Site default ({{ $siteTimezone }})</option>
                  @foreach ($timezones as $zone)
                  <option value="{{ $zone }}" @selected(old('timezone', $admin->timezone) === $zone)>{{ str_replace('_', ' ', $zone) }}</option>
                  @endforeach
                </select>
                @error('timezone')<div class="invalid-feedback d-block" id="f_timezone_error">{{ $message }}</div>@enderror
              </div>
            </div>
          </div>

          <div class="ad-form-section">
            <h3>Confirm</h3>
            <p>Only needed when you change your email.</p>
            <div class="row g-3">
              @include('admin.settings.partials.field', ['name' => 'current_password', 'id' => 'f_profile_current_password', 'label' => 'Current password', 'type' => 'password', 'value' => '', 'optional' => true, 'attrs' => ['autocomplete' => 'current-password']])
            </div>
          </div>

          <div class="ad-form-actions"><button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Save profile</button></div>
        </form>
      </section>
    </div>

    <div class="col-xl-4">
      <section class="ad-card h-auto" id="security" aria-labelledby="stPassword">
        <div class="ad-card-head p-0 mb-1"><h2 id="stPassword">Change password</h2></div>
        <p class="ad-card-sub mb-3">At least 12 characters with letters and numbers. Your other browsers are signed out.</p>
        <form method="POST" action="{{ route('admin.account.password.update') }}" class="ad-form" novalidate>
          @csrf
          @method('PUT')
          @foreach ([['current_password', 'Current password', 'current-password'], ['password', 'New password', 'new-password'], ['password_confirmation', 'Confirm new password', 'new-password']] as [$field, $label, $auto])
          <div class="mb-3">
            <label class="form-label" for="pw_{{ $field }}">{{ $label }}</label>
            <input type="password" class="form-control @error($field, 'password') is-invalid @enderror" id="pw_{{ $field }}" name="{{ $field }}" autocomplete="{{ $auto }}" maxlength="255" required @error($field, 'password') aria-invalid="true" aria-describedby="pw_{{ $field }}_error" @enderror>
            @error($field, 'password')<div class="invalid-feedback d-block" id="pw_{{ $field }}_error">{{ $message }}</div>@enderror
          </div>
          @endforeach
          <button type="submit" class="btn btn-brand w-100"><i class="fa-solid fa-key"></i>Change password</button>
        </form>
      </section>

      <section class="ad-card h-auto mt-3" aria-labelledby="stSecurity">
        <div class="ad-card-head p-0 mb-3"><h2 id="stSecurity">Security</h2></div>
        <ul class="sys-list list-unstyled mb-3">
          <li><span>Last sign-in</span><span class="text-end">{{ $when($admin->last_login_at) ?? 'Never' }}@if ($admin->last_login_ip)<small class="d-block muted">{{ $admin->last_login_ip }}</small>@endif</span></li>
          <li><span>Password changed</span><span class="text-end">{{ $when($admin->password_changed_at) ?? 'Not yet' }}</span></li>
          <li><span>Role</span><span class="text-end">{{ $admin->role?->name ?? '—' }}<small class="d-block muted">A Super Admin changes roles</small></span></li>
        </ul>
        <form method="POST" action="{{ route('admin.account.sessions.logout') }}" novalidate data-confirm="Sign out of every other browser where you're signed in?">
          @csrf
          <h3 class="h6 mb-1">Sign out of other browsers</h3>
          <p class="ad-card-sub mb-2">Use this if you signed in on a shared or lost device.</p>
          <label class="form-label visually-hidden" for="ss_current_password">Current password</label>
          <input type="password" class="form-control @error('current_password', 'sessions') is-invalid @enderror" id="ss_current_password" name="current_password" placeholder="Current password" autocomplete="current-password" maxlength="255" required @error('current_password', 'sessions') aria-invalid="true" aria-describedby="ss_error" @enderror>
          @error('current_password', 'sessions')<div class="invalid-feedback d-block" id="ss_error">{{ $message }}</div>@enderror
          <button type="submit" class="btn btn-ghost-ad w-100 mt-2"><i class="fa-solid fa-right-from-bracket"></i>Sign out other browsers</button>
        </form>
      </section>
    </div>
  </div>
@endsection
