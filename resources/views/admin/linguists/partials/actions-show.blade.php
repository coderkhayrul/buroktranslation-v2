@can('update', $linguist)
  @unless ($linguist->isApproved())
  <form method="POST" action="{{ route('admin.linguists.approve', $linguist) }}" class="d-inline" data-confirm="Let {{ $linguist->fullName() }} sign in and receive work?">
    @csrf
    <button type="submit" class="btn btn-ghost-ad"><i class="fa-solid fa-user-check"></i><span>{{ $linguist->isSuspended() ? 'Reactivate' : 'Approve' }}</span></button>
  </form>
  @endunless
  <a href="{{ route('admin.linguists.edit', $linguist) }}" class="btn btn-brand"><i class="fa-solid fa-pen"></i><span>Edit</span></a>
@endcan
@can('create', App\Models\Assignment::class)
  @if ($linguist->isApproved())<a href="{{ route('admin.assignments.create', ['linguist' => $linguist->id]) }}" class="btn btn-ghost-ad"><i class="fa-solid fa-plus"></i><span>Assign work</span></a>@endif
@endcan
