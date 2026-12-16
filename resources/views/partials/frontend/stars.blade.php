{{-- Font Awesome stars for a 0–5 rating (half stars at .5). Needs $value. --}}
@for ($i = 1; $i <= 5; $i++)<i class="{{ $value >= $i ? 'fa-solid fa-star' : ($value >= $i - 0.5 ? 'fa-solid fa-star-half-stroke' : 'fa-regular fa-star') }}"></i>@endfor
