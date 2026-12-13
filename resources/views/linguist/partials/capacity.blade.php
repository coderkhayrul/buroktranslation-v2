{{-- Weekly capacity bar. Vars: $load = ['used' => int pages, 'capacity' => int pages, 'percent' => int] --}}
@php $over = $load['capacity'] > 0 && $load['used'] > $load['capacity']; @endphp
<div class="d-flex justify-content-between mb-1">
  <span class="muted">Pages due this week</span>
  <strong>{{ $load['used'] }} / {{ $load['capacity'] ?: '—' }}</strong>
</div>
<div class="progress" role="progressbar" aria-label="Weekly capacity used" aria-valuenow="{{ min(100, $load['percent']) }}" aria-valuemin="0" aria-valuemax="100" style="height: 8px;">
  <div class="progress-bar {{ $over ? 'bg-danger' : '' }}" style="width: {{ min(100, $load['percent']) }}%; {{ $over ? '' : 'background-color: #1C995E;' }}"></div>
</div>
<small class="muted d-block mt-1">@if ($load['capacity'] === 0) Weekly capacity is not set. @elseif ($over) Over capacity this week. @else {{ $load['capacity'] - $load['used'] }} pages free. @endif</small>
