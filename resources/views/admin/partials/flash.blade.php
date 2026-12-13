{{-- Errors that don't belong to a form field (e.g. a refused delete). Success messages show as toasts. --}}
@foreach (($keys ?? []) as $key)
  @error($key)
  <div class="ad-flash error" role="alert"><i class="fa-solid fa-circle-exclamation"></i><p>{{ $message }}</p></div>
  @enderror
@endforeach
