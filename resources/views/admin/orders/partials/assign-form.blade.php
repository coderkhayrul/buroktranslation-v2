{{-- Vars: $order, $linguists (approved, with this pair), $loads, $activeAssignment --}}
@php $tz = config('app.display_timezone', 'UTC'); @endphp
@if ($order->source_language_id === null)
  <p class="form-text mb-0 mt-3">This order has no language pair, so use <a href="{{ route('admin.assignments.create', ['order' => $order->number]) }}">New assignment</a>.</p>
@elseif ($linguists->isEmpty())
  <p class="form-text mb-0 mt-3">No approved linguist translates {{ $order->pairLabel() }} yet.</p>
@else
  <form method="POST" action="{{ route('admin.orders.assign', $order) }}" class="ad-form mt-3" novalidate data-busy>
    @csrf
    <h3 class="h6">{{ $activeAssignment ? 'Reassign to another linguist' : 'Assign a linguist' }}</h3>
    <input type="hidden" name="source_language_id" value="{{ $order->source_language_id }}">
    <input type="hidden" name="target_language_id" value="{{ $order->target_language_id }}">
    <div class="row g-2">
      <div class="col-12">
        <label class="form-label" for="as_linguist">Linguist</label>
        <select class="form-select @error('linguist_id') is-invalid @enderror" id="as_linguist" name="linguist_id" required>
          <option value="">Choose a linguist</option>
          @foreach ($linguists as $l)
            @php $load = $loads[$l->id]; @endphp
            <option value="{{ $l->id }}" @selected((int) old('linguist_id') === $l->id) @disabled($activeAssignment?->linguist_id === $l->id)>{{ $l->fullName() }} · {{ $l->is_available ? 'available' : 'away' }} · {{ $load['used'] }}/{{ $load['capacity'] ?: '—' }} pages this week</option>
          @endforeach
        </select>
      </div>
      <div class="col-sm-6">
        <label class="form-label" for="as_units">{{ ucfirst($order->service_type->unit()) }}s</label>
        <input type="number" class="form-control @error('units') is-invalid @enderror" id="as_units" name="units" min="1" value="{{ old('units', $order->quantity) }}" required>
      </div>
      <div class="col-sm-6">
        <label class="form-label" for="as_rate">Rate <span class="muted">(optional)</span></label>
        <div class="input-group"><span class="input-group-text">$</span><input type="text" inputmode="decimal" class="form-control @error('rate') is-invalid @enderror" id="as_rate" name="rate" value="{{ old('rate') }}" placeholder="Linguist's rate"></div>
      </div>
      <div class="col-12">
        <label class="form-label" for="as_due">Linguist deadline</label>
        <input type="datetime-local" class="form-control @error('due_at') is-invalid @enderror" id="as_due" name="due_at" value="{{ old('due_at', $order->due_at?->copy()->subHours(4)->max(now()->addHour())->timezone($tz)->format('Y-m-d\TH:i')) }}" required>
        <div class="form-text">Leave time for the review before the customer's due date.</div>
      </div>
      <div class="col-12">
        <label class="form-label" for="as_instructions">Instructions <span class="muted">(optional)</span></label>
        <textarea class="form-control" id="as_instructions" name="instructions" rows="2" maxlength="2000">{{ old('instructions', $order->name_spelling ? 'Spell names as: '.$order->name_spelling : null) }}</textarea>
      </div>
      @if ($activeAssignment)
        <div class="col-12">
          <label class="form-label" for="as_reason">Why reassign?</label>
          <input type="text" class="form-control @error('reassign_reason') is-invalid @enderror" id="as_reason" name="reassign_reason" maxlength="500" value="{{ old('reassign_reason') }}" required>
          <div class="form-text">{{ $activeAssignment->linguist->fullName() }}'s assignment is cancelled first.</div>
        </div>
      @endif
    </div>
    <div class="ad-form-actions"><button type="submit" class="btn btn-ghost-ad"><i class="fa-solid fa-user-plus"></i>{{ $activeAssignment ? 'Reassign' : 'Send offer' }}</button></div>
  </form>
@endif
