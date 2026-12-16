{{-- The admin's avatar, or their initials. Expects $admin; optional $size ('' | 'lg' | 'xl'), $px, $alt. --}}
@php
    $avatarUrl = $admin?->avatarUrl();
    $avatarClass = trim('ad-avatar '.($size ?? ''));
@endphp
@if ($avatarUrl)
<img src="{{ $avatarUrl }}" alt="{{ $alt ?? '' }}" width="{{ $px ?? 36 }}" height="{{ $px ?? 36 }}" class="{{ $avatarClass }}">
@elseif (! empty($alt))
<span class="{{ $avatarClass }}" role="img" aria-label="{{ $alt }}">{{ $admin?->initials() ?: 'A' }}</span>
@else
<span class="{{ $avatarClass }}" aria-hidden="true">{{ $admin?->initials() ?: 'A' }}</span>
@endif
