@if (\App\Models\BusinessAccount::enabled())
@can('generate', App\Models\Invoice::class)
<form method="POST" action="{{ route('admin.invoices.generate') }}" class="d-flex gap-2 align-items-start" novalidate data-busy data-confirm="Issue monthly invoices for business accounts for this month? Orders already invoiced are skipped.">
  @csrf
  <div>
    <input type="month" name="month" value="{{ old('month', $lastMonth) }}" max="{{ $lastMonth }}" class="form-control @error('month') is-invalid @enderror" aria-label="Month to invoice" required>
    @error('month')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
  </div>
  <button type="submit" class="btn btn-brand"><i class="fa-solid fa-file-invoice"></i><span>Issue monthly invoices</span></button>
</form>
@endcan
@endif
