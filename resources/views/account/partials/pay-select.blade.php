{{-- Compact gateway chooser + Pay button. Expects $action, $gateways, $label (optional). --}}
@if ($gateways === [])
  <small class="text-muted">Online payment is unavailable right now.</small>
@else
<form method="POST" action="{{ $action }}" class="acc-inline-pay" data-busy>
  @csrf
  <label class="visually-hidden" for="{{ $id }}">Payment method</label>
  <select class="form-select" name="payment" id="{{ $id }}" required>
    @foreach ($gateways as $gateway)
      <option value="{{ $gateway->value }}">{{ $gateway->label() }}</option>
    @endforeach
  </select>
  <button type="submit" class="btn btn-brand btn-sm-acc">{{ $label ?? 'Pay now' }}</button>
</form>
@endif
