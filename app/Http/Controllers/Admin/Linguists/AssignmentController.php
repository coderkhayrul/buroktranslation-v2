<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Linguists;

use App\Enums\AssignmentStatus;
use App\Enums\LinguistStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\FinanceIndexRequest;
use App\Http\Requests\Admin\Linguists\AddSourceFilesRequest;
use App\Http\Requests\Admin\Linguists\AssignmentNoteRequest;
use App\Http\Requests\Admin\Linguists\StoreAssignmentRequest;
use App\Models\Assignment;
use App\Models\Language;
use App\Models\Linguist;
use App\Models\Order;
use App\Services\Linguist\AssignmentService;
use App\Services\Linguist\LinguistProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function __construct(private readonly AssignmentService $assignments) {}

    public function index(FinanceIndexRequest $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('viewAny', Assignment::class);
        $filters = $request->filters();
        $filters['status'] ??= 'active';

        return view('admin.assignments.index', [
            'assignments' => $this->assignments->paginate($filters),
            'counts' => $this->assignments->counts(),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request, LinguistProfileService $profiles): View
    {
        Gate::forUser($request->user('admin'))->authorize('create', Assignment::class);
        $linguists = Linguist::query()->where('status', LinguistStatus::Approved->value)
            ->with(['languagePairs.source:id,name_en', 'languagePairs.target:id,name_en'])
            ->orderByDesc('is_available')->orderBy('first_name')->get();

        return view('admin.assignments.create', [
            'order' => Order::query()->where('number', mb_strtoupper((string) $request->query('order')))->first(),
            'linguists' => $linguists,
            'loads' => $linguists->mapWithKeys(fn (Linguist $l): array => [$l->id => $profiles->weeklyLoad($l)]),
            'languages' => Language::query()->where('is_active', true)->orderBy('name_en')->get(['id', 'name_en']),
        ]);
    }

    public function store(StoreAssignmentRequest $request): RedirectResponse
    {
        $assignment = $this->assignments->assign(
            $request->order(),
            Linguist::query()->findOrFail($request->validated('linguist_id')),
            $request->assignmentData(),
            $request->file('source_files', []),
            $request->user('admin'),
        );

        return to_route('admin.assignments.show', $assignment)->with('status', 'Assignment sent to '.$assignment->linguist->fullName().'.');
    }

    public function show(Request $request, Assignment $assignment): View
    {
        Gate::forUser($request->user('admin'))->authorize('view', $assignment);
        $assignment->load([
            'order', 'linguist', 'source:id,name_en', 'target:id,name_en', 'assignedBy:id,name', 'payout:id,reference,status',
            'notes' => fn ($q) => $q->latest()->with('admin:id,name'),
        ]);

        return view('admin.assignments.show', [
            'assignment' => $assignment,
            'sourceFiles' => $assignment->order->files()->where('kind', 'source')->latest()->get(),
            'deliveredFiles' => $assignment->deliveredFiles()->latest()->get(),
        ]);
    }

    public function complete(Request $request, Assignment $assignment): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('manage', $assignment);
        $this->assignments->complete($assignment, $request->user('admin'));

        return back()->with('status', 'Delivery approved. The job is added to the linguist\'s earnings.');
    }

    public function revision(AssignmentNoteRequest $request, Assignment $assignment): RedirectResponse
    {
        $this->assignments->requestRevision($assignment, $request->user('admin'), $request->validated('body'), $request->boolean('from_customer'));

        return back()->with('status', 'Revision requested.');
    }

    public function cancel(AssignmentNoteRequest $request, Assignment $assignment): RedirectResponse
    {
        $this->assignments->cancel($assignment, $request->user('admin'), $request->validated('body'));

        return back()->with('status', 'Assignment cancelled.');
    }

    public function note(AssignmentNoteRequest $request, Assignment $assignment): RedirectResponse
    {
        $this->assignments->addNote($assignment, $request->user('admin'), $request->validated('body'), $request->boolean('from_customer'));

        return back()->with('status', 'Note added. The linguist sees it on the assignment.');
    }

    public function addFiles(AddSourceFilesRequest $request, Assignment $assignment): RedirectResponse
    {
        abort_unless($assignment->status->isActive(), 409);
        $this->assignments->addSourceFiles($assignment->load('order'), $request->file('source_files'), $request->user('admin'));

        return back()->with('status', 'Source files added.');
    }
}
