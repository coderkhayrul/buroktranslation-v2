<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Linguists;

use App\Enums\LinguistStatus;
use App\Enums\Specialization;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Linguists\LinguistIndexRequest;
use App\Http\Requests\Admin\Linguists\SuspendLinguistRequest;
use App\Http\Requests\Admin\Linguists\UpdateLinguistRequest;
use App\Models\Language;
use App\Models\Linguist;
use App\Services\Linguist\AssignmentService;
use App\Services\Linguist\LinguistAccountService;
use App\Services\Linguist\LinguistProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LinguistController extends Controller
{
    public function __construct(private readonly LinguistProfileService $profiles) {}

    public function index(LinguistIndexRequest $request): View
    {
        Gate::authorize('viewAny', Linguist::class);

        return view('admin.linguists.index', [
            'linguists' => $this->profiles->paginate($request->filters()),
            'counts' => $this->profiles->counts(),
            'filters' => $request->filters(),
            'languages' => Language::query()->orderBy('name_en')->get(['id', 'name_en']),
        ]);
    }

    public function show(Linguist $linguist, AssignmentService $assignments): View
    {
        Gate::authorize('view', $linguist);
        $linguist->load(['languagePairs.source:id,name_en', 'languagePairs.target:id,name_en', 'approver:id,name']);

        return view('admin.linguists.show', [
            'linguist' => $linguist,
            'load' => $this->profiles->weeklyLoad($linguist),
            'earnings' => $assignments->earnings($linguist),
            'recent' => $linguist->assignments()->with(['order:id,number', 'source:id,name_en', 'target:id,name_en'])->latest()->limit(10)->get(),
        ]);
    }

    public function edit(Linguist $linguist): View
    {
        Gate::authorize('update', $linguist);

        return view('admin.linguists.edit', [
            'linguist' => $linguist->load('languagePairs'),
            'languages' => Language::query()->orderByDesc('is_active')->orderBy('name_en')->get(['id', 'name_en', 'is_active']),
            'specializations' => Specialization::cases(),
        ]);
    }

    public function update(UpdateLinguistRequest $request, Linguist $linguist): RedirectResponse
    {
        $this->profiles->adminUpdate($linguist, $request->profileData(), $request->user('admin'));

        return to_route('admin.linguists.show', $linguist)->with('status', 'Linguist saved.');
    }

    public function approve(Request $request, Linguist $linguist, LinguistAccountService $accounts): RedirectResponse
    {
        Gate::authorize('update', $linguist);
        abort_if($linguist->status === LinguistStatus::Approved, 409);
        $accounts->approve($linguist, $request->user('admin'));

        return back()->with('status', $linguist->fullName().' can sign in and receive work.');
    }

    public function suspend(SuspendLinguistRequest $request, Linguist $linguist, LinguistAccountService $accounts): RedirectResponse
    {
        abort_if($linguist->status === LinguistStatus::Suspended, 409);
        $accounts->suspend($linguist, $request->user('admin'), $request->validated('reason'));

        return back()->with('status', $linguist->fullName().' is suspended and signed out.');
    }
}
