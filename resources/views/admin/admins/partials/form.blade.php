{{-- Shared admin form. Expects $roles; $subject is the admin being edited (null when creating). --}}
@php
    $editing = isset($subject);
    $actor = auth('admin')->user();
    $isSelf = $editing && $subject->is($actor);
@endphp
<form method="POST" action="{{ $editing ? route('admin.admins.update', $subject) : route('admin.admins.store') }}" class="ad-form" novalidate>
  @csrf
  @if ($editing) @method('PUT') @endif

  <div class="ad-form-section">
    <h3>Account</h3>
    <p>The name and work email this person signs in with.</p>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="name">Full name</label>
        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $subject->name ?? '') }}" maxlength="120" required autocomplete="off">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="col-md-6">
        <label class="form-label" for="email">Work email</label>
        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $subject->email ?? '') }}" maxlength="255" required autocomplete="off">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Access</h3>
    <p>The role decides which parts of the admin panel this person can open.</p>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="role_id">Role</label>
        <select class="form-select @error('role_id') is-invalid @enderror" id="role_id" name="role_id" required @disabled($isSelf)>
          <option value="">Choose a role</option>
          @foreach ($roles as $role)
            <option value="{{ $role->id }}" @selected((int) old('role_id', $subject->role_id ?? 0) === $role->id)>{{ $role->name }}</option>
          @endforeach
        </select>
        @if ($isSelf)
          <input type="hidden" name="role_id" value="{{ $subject->role_id }}">
          <div class="form-text">You can't change your own role.</div>
        @endif
        @error('role_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      </div>
      <div class="col-12">
        <label class="ad-switch" for="is_active">
          <input type="hidden" name="is_active" value="{{ $isSelf ? 1 : 0 }}">
          <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $subject->is_active ?? true)) @disabled($isSelf)>
          <span><strong>Account active</strong><small>{{ $isSelf ? "You can't deactivate your own account." : 'Turn off to block sign-in without removing the account. Current sessions end on their next request.' }}</small></span>
        </label>
      </div>
    </div>
  </div>

  <div class="ad-form-section">
    <h3>{{ $editing ? 'Change password' : 'Password' }}</h3>
    <p>{{ $editing ? 'Leave blank to keep the current password.' : 'Share it with them securely; they can change it with "Forgot password".' }} At least 12 characters, with letters and numbers.</p>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="password">{{ $editing ? 'New password' : 'Password' }}@if ($editing)<span class="opt">optional</span>@endif</label>
        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" autocomplete="new-password" @required(! $editing)>
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="col-md-6">
        <label class="form-label" for="password_confirmation">Confirm password</label>
        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" autocomplete="new-password" @required(! $editing)>
      </div>
    </div>
  </div>

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>{{ $editing ? 'Save changes' : 'Add admin' }}</button>
    <a href="{{ route('admin.admins.index') }}" class="btn btn-ghost-ad">Cancel</a>
  </div>
</form>
