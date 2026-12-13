{{-- Switch between Admins and Roles (roles only for Super Admins). --}}
<div class="tabs-line pad" role="navigation" aria-label="Admins and roles">
  <a href="{{ route('admin.admins.index') }}" class="tab-line @if (request()->routeIs('admin.admins.*')) active @endif" @if (request()->routeIs('admin.admins.*')) aria-current="page" @endif>Admins</a>
  @if (auth('admin')->user()->isSuperAdmin())
  <a href="{{ route('admin.roles.index') }}" class="tab-line @if (request()->routeIs('admin.roles.*')) active @endif" @if (request()->routeIs('admin.roles.*')) aria-current="page" @endif>Roles and permissions</a>
  @endif
</div>
