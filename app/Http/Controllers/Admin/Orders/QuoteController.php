<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Orders;

use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Orders\QuoteIndexRequest;
use App\Http\Requests\Admin\Orders\SaveQuoteRequest;
use App\Models\Language;
use App\Models\Quote;
use App\Models\QuoteFile;
use App\Services\Orders\QuoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuoteController extends Controller
{
    public function __construct(private readonly QuoteService $quotes) {}

    public function index(QuoteIndexRequest $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('viewAny', Quote::class);
        $filters = $request->filters();

        return view('admin.quotes.index', [
            'quotes' => $this->quotes->paginate($filters),
            'counts' => $this->quotes->counts(),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('create', Quote::class);

        return view('admin.quotes.form', ['quote' => new Quote(['valid_until' => now()->addDays(14), 'turnaround_hours' => 48]), 'languages' => $this->languages()]);
    }

    public function store(SaveQuoteRequest $request): RedirectResponse
    {
        $quote = $this->quotes->create($request->quoteData(), $request->file('files', []), $request->user('admin'));

        return to_route('admin.quotes.show', $quote)->with('status', "Quote {$quote->reference} saved as a draft. Send it when it's ready.");
    }

    public function show(Request $request, Quote $quote): View
    {
        Gate::forUser($request->user('admin'))->authorize('view', $quote);

        return view('admin.quotes.show', ['quote' => $quote->load(['source:id,name_en', 'target:id,name_en', 'files', 'order', 'creator:id,name'])]);
    }

    public function edit(Request $request, Quote $quote): View|RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('manage', $quote);

        if (! in_array($quote->status, [QuoteStatus::Draft, QuoteStatus::Sent], true)) {
            return to_route('admin.quotes.show', $quote)->withErrors(['quote' => "This quote is {$quote->status->label()} and can't be changed."]);
        }

        return view('admin.quotes.form', ['quote' => $quote->load('files'), 'languages' => $this->languages()]);
    }

    public function update(SaveQuoteRequest $request, Quote $quote): RedirectResponse
    {
        $this->quotes->update($quote, $request->quoteData(), $request->file('files', []), $request->user('admin'));

        return to_route('admin.quotes.show', $quote)->with('status', $quote->status === QuoteStatus::Sent ? 'Quote updated. The customer sees the new price on their link.' : 'Quote updated.');
    }

    public function send(Request $request, Quote $quote): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('manage', $quote);
        $this->quotes->send($quote, $request->user('admin'));

        return back()->with('status', "Quote sent to {$quote->customer_email}.");
    }

    public function cancel(Request $request, Quote $quote): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('manage', $quote);
        $this->quotes->cancel($quote, $request->user('admin'));

        return back()->with('status', 'Quote cancelled. Its link no longer works.');
    }

    /** The customer accepted another way (email, phone): create the order; they pay from their link. */
    public function convert(Request $request, Quote $quote): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('manage', $quote);

        if ($quote->shipping_method !== null) {
            return back()->withErrors(['quote' => 'This quote includes a printed copy: the customer accepts it from their link so they can enter the shipping address.']);
        }

        $order = $this->quotes->convert($quote, [], $request->user('admin'));

        return to_route('admin.orders.show', $order)->with('status', "Order {$order->number} created. It starts once the customer pays from their quote link.");
    }

    public function download(Request $request, QuoteFile $file): StreamedResponse
    {
        Gate::forUser($request->user('admin'))->authorize('view', $file->quote);

        return $this->quotes->download($file);
    }

    public function removeFile(Request $request, QuoteFile $file): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('manage', $file->quote);
        $this->quotes->removeFile($file);

        return back()->with('status', 'File removed.');
    }

    /** @return \Illuminate\Support\Collection<int, Language> */
    private function languages(): \Illuminate\Support\Collection
    {
        return Language::query()->active()->orderBy('name_en')->get(['id', 'name_en']);
    }
}
