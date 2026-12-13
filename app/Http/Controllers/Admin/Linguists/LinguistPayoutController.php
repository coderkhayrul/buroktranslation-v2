<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Linguists;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\FinanceIndexRequest;
use App\Http\Requests\Admin\Linguists\MarkPayoutPaidRequest;
use App\Http\Requests\Admin\Linguists\StorePayoutRequest;
use App\Models\Linguist;
use App\Models\LinguistPayout;
use App\Services\Linguist\LinguistPayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LinguistPayoutController extends Controller
{
    public function __construct(private readonly LinguistPayoutService $payouts) {}

    public function index(FinanceIndexRequest $request): View
    {
        Gate::authorize('viewAny', LinguistPayout::class);
        $owed = $this->payouts->owed();

        return view('admin.linguist-payouts.index', [
            'payouts' => $this->payouts->paginate($request->filters()),
            'counts' => $this->payouts->counts(),
            'filters' => $request->filters(),
            'owed' => $owed,
            'owedLinguists' => Linguist::query()->whereKey($owed->pluck('linguist_id'))->get(['id', 'first_name', 'last_name', 'payout_method'])->keyBy('id'),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', LinguistPayout::class);
        $linguist = Linguist::query()->findOrFail((int) $request->query('linguist'));

        return view('admin.linguist-payouts.create', [
            'linguist' => $linguist,
            'assignments' => $this->payouts->unpaidAssignments($linguist),
        ]);
    }

    public function store(StorePayoutRequest $request): RedirectResponse
    {
        $linguist = Linguist::query()->findOrFail($request->validated('linguist_id'));
        $payout = $this->payouts->create($linguist, array_map('intval', $request->validated('assignments')), $request->validated('note'), $request->user('admin'));

        return to_route('admin.linguist-payouts.show', $payout)->with('status', "Payout {$payout->reference} created. Send the money, then mark it as paid.");
    }

    public function show(LinguistPayout $payout): View
    {
        Gate::authorize('view', $payout);
        $payout->load(['linguist', 'creator:id,name', 'payer:id,name', 'assignments' => fn ($q) => $q->with(['order:id,number', 'source:id,name_en', 'target:id,name_en'])->orderBy('completed_at')]);

        return view('admin.linguist-payouts.show', ['payout' => $payout]);
    }

    public function paid(MarkPayoutPaidRequest $request, LinguistPayout $payout): RedirectResponse
    {
        $this->payouts->markPaid($payout, $request->validated('paid_reference'), $request->user('admin'));

        return back()->with('status', "Payout {$payout->reference} marked as paid.");
    }

    public function cancel(Request $request, LinguistPayout $payout): RedirectResponse
    {
        Gate::authorize('settle', $payout);
        $this->payouts->cancel($payout, $request->user('admin'));

        return to_route('admin.linguist-payouts.index')->with('status', "Payout {$payout->reference} cancelled. Its jobs can go on a new payout.");
    }
}
