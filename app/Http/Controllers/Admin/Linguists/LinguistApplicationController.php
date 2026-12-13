<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Linguists;

use App\Enums\LinguistApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\FinanceIndexRequest;
use App\Http\Requests\Admin\Linguists\DecideApplicationRequest;
use App\Models\LinguistApplication;
use App\Services\Linguist\LinguistApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LinguistApplicationController extends Controller
{
    public function __construct(private readonly LinguistApplicationService $applications) {}

    public function index(FinanceIndexRequest $request): View
    {
        Gate::authorize('viewAny', LinguistApplication::class);
        $filters = $request->filters();
        $filters['status'] ??= LinguistApplicationStatus::Pending->value;

        return view('admin.linguist-applications.index', [
            'applications' => $this->applications->paginate($filters),
            'counts' => $this->applications->counts(),
            'filters' => $filters,
            'statuses' => LinguistApplicationStatus::cases(),
        ]);
    }

    public function show(LinguistApplication $application): View
    {
        Gate::authorize('view', $application);

        return view('admin.linguist-applications.show', ['application' => $application->load('reviewer:id,name', 'linguist:id,first_name,last_name')]);
    }

    public function cv(LinguistApplication $application): StreamedResponse
    {
        Gate::authorize('view', $application);

        return $this->applications->downloadCv($application);
    }

    public function approve(DecideApplicationRequest $request, LinguistApplication $application): RedirectResponse
    {
        $linguist = $this->applications->approve($application, $request->user('admin'), $request->validated('note'));

        return to_route('admin.linguists.edit', $linguist)->with('status', 'Approved. We emailed '.$linguist->first_name.' a link to set a password. Set their rates and capacity below.');
    }

    public function reject(DecideApplicationRequest $request, LinguistApplication $application): RedirectResponse
    {
        $this->applications->reject($application, $request->user('admin'), $request->validated('note'), $request->boolean('notify'));

        return to_route('admin.linguist-applications.index')->with('status', "Application {$application->reference} rejected.");
    }
}
