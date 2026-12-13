{{-- Shared role form. Expects $role (unsaved when creating), $groups (permissions by group), $selected (ids). --}}
@php
    $editing = $role->exists;
    $checked = collect(old('permissions', $selected))->map(fn ($id) => (int) $id)->all();
@endphp
<form method="POST" action="{{ $editing ? route('admin.roles.update', $role) : route('admin.roles.store') }}" class="ad-form ad-form-wide" novalidate>
  @csrf
  @if ($editing) @method('PUT') @endif

  <div class="ad-form-section ad-form-narrow">
    <h3>Role</h3>
    <p>A short name the team will recognise, like "Finance" or "Content editor".</p>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="name">Name</label>
        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $role->name) }}" maxlength="80" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="col-12">
        <label class="form-label" for="description">Description<span class="opt">optional</span></label>
        <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" maxlength="255" rows="2">{{ old('description', $role->description) }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Permissions</h3>
    <p>Tick what this role can do. Changes apply to every admin in the role on their next page load.</p>
    @error('permissions')<div class="ad-flash error mb-3"><i class="fa-solid fa-circle-exclamation"></i><p>{{ $message }}</p></div>@enderror
    @error('permissions.*')<div class="ad-flash error mb-3"><i class="fa-solid fa-circle-exclamation"></i><p>{{ $message }}</p></div>@enderror
    <div class="perm-grid">
      @foreach ($groups as $group => $permissions)
      <fieldset class="perm-group">
        <div class="perm-group-head">
          <legend class="m-0 p-0 fs-6"><strong>{{ $group }}</strong></legend>
          <button type="button" class="link-btn" data-check-group>Select all</button>
        </div>
        @foreach ($permissions as $permission)
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->id }}" id="perm{{ $permission->id }}" @checked(in_array($permission->id, $checked, true))>
          <label class="form-check-label" for="perm{{ $permission->id }}">{{ $permission->name }}</label>
        </div>
        @endforeach
      </fieldset>
      @endforeach
    </div>
  </div>

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>{{ $editing ? 'Save role' : 'Create role' }}</button>
    <a href="{{ route('admin.roles.index') }}" class="btn btn-ghost-ad">Cancel</a>
  </div>
</form>
