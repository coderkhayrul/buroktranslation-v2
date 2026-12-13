{{-- Edit / delete dropdown for a list row. Vars: $item (model, for policy checks), $label, $editUrl, $deleteUrl, $confirm --}}
@canany(['update', 'delete'], $item)
<div class="dropdown">
  <button type="button" class="row-menu" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for {{ $label }}"><i class="fa-solid fa-ellipsis"></i></button>
  <ul class="dropdown-menu dropdown-menu-end ad-menu">
    @can('update', $item)
    <li><a class="dropdown-item" href="{{ $editUrl }}"><i class="fa-solid fa-pen"></i>Edit</a></li>
    @endcan
    @can('delete', $item)
    <li><hr class="dropdown-divider"></li>
    <li>
      <form method="POST" action="{{ $deleteUrl }}" data-confirm="{{ $confirm }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="dropdown-item text-danger-soft"><i class="fa-solid fa-trash-can"></i>Remove</button>
      </form>
    </li>
    @endcan
  </ul>
</div>
@endcanany
