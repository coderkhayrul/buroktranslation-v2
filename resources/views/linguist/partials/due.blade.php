{{-- Deadline with a live countdown. Vars: $assignment --}}
<span class="d-block">{{ $assignment->due_at->timezone(config('app.display_timezone'))->format('D, M j · g:i A') }}</span>
@if ($assignment->status->isActive() && $assignment->status !== \App\Enums\AssignmentStatus::Delivered)
<small class="d-block fw-semibold {{ $assignment->isOverdue() ? 'text-danger' : '' }}" data-due="{{ $assignment->due_at->utc()->toIso8601String() }}">{{ $assignment->isOverdue() ? 'Overdue' : $assignment->due_at->diffForHumans(['parts' => 2, 'syntax' => \Carbon\CarbonInterface::DIFF_RELATIVE_TO_NOW]) }}</small>
@endif
