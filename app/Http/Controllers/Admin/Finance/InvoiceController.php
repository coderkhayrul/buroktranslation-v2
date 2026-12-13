<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Finance;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\FinanceIndexRequest;
use App\Http\Requests\Admin\Finance\GenerateInvoicesRequest;
use App\Jobs\GenerateMonthlyInvoices;
use App\Models\Invoice;
use App\Services\Invoices\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceService $invoices) {}

    public function index(FinanceIndexRequest $request): View
    {
        Gate::authorize('viewAny', Invoice::class);

        return view('admin.invoices.index', [
            'invoices' => $this->invoices->paginate($request->filters()),
            'filters' => $request->filters(),
            'types' => InvoiceType::cases(),
            'statuses' => InvoiceStatus::cases(),
            'lastMonth' => now()->subMonthNoOverflow()->format('Y-m'),
        ]);
    }

    public function show(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);
        $invoice->load(['order', 'orders:id,number,invoice_id,payment_status,total_cents,created_at', 'user']);

        return view('admin.invoices.show', ['invoice' => $invoice]);
    }

    /** ?inline=1 opens it in the browser; otherwise it downloads. */
    public function pdf(Request $request, Invoice $invoice): Response
    {
        Gate::authorize('view', $invoice);

        return $this->invoices->pdf($invoice->loadMissing('order'), download: ! $request->boolean('inline'));
    }

    public function generate(GenerateInvoicesRequest $request): RedirectResponse
    {
        GenerateMonthlyInvoices::dispatch($request->validated('month'), $request->user('admin')->id);

        return to_route('admin.invoices.index')->with('status', 'Monthly invoices are being issued for '.date('F Y', (int) strtotime($request->validated('month').'-01')).'. They will appear here in a moment.');
    }
}
