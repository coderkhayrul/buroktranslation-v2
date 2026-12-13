<a href="{{ route('admin.invoices.pdf', [$invoice, 'inline' => 1]) }}" class="btn btn-ghost-ad" target="_blank" rel="noopener"><i class="fa-solid fa-eye"></i><span>View PDF</span></a>
<a href="{{ route('admin.invoices.pdf', $invoice) }}" class="btn btn-brand"><i class="fa-solid fa-file-arrow-down"></i><span>Download PDF</span></a>
