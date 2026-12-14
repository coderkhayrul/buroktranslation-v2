<?php

declare(strict_types=1);

namespace App\Http\Controllers\Linguist;

use App\Enums\OrderFileKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Linguist\DeclineAssignmentRequest;
use App\Http\Requests\Linguist\UploadDeliveryRequest;
use App\Models\Assignment;
use App\Models\OrderFile;
use App\Services\Linguist\AssignmentService;
use App\Services\Orders\OrderFileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The linguist's own assignments. Every action goes through AssignmentPolicy (own assignments only). */
class AssignmentController extends Controller
{
    private const TABS = ['active', 'offered', 'delivered', 'completed', 'closed'];

    public function __construct(private readonly AssignmentService $assignments) {}

    public function index(Request $request): View
    {
        $linguist = $request->user('linguist');
        $tab = in_array($request->query('tab'), self::TABS, true) ? (string) $request->query('tab') : 'active';

        return view('linguist.assignments.index', [
            'assignments' => $this->assignments->forLinguist($linguist, $tab),
            'counts' => $this->assignments->counts($linguist),
            'tab' => $tab,
        ]);
    }

    public function show(Request $request, Assignment $assignment): View
    {
        Gate::forUser($request->user('linguist'))->authorize('view', $assignment);
        $assignment->load(['order:id,number,service_type,quantity', 'source:id,name_en', 'target:id,name_en', 'payout:id,reference,status', 'notes' => fn ($q) => $q->latest()]);

        return view('linguist.assignments.show', [
            'assignment' => $assignment,
            // Source files only while the assignment is open (the download policy says the same).
            'sourceFiles' => $assignment->status->isActive() ? $assignment->order->files()->where('kind', OrderFileKind::Source->value)->latest()->get() : collect(),
            'deliveredFiles' => $assignment->deliveredFiles()->latest()->get(),
        ]);
    }

    public function accept(Request $request, Assignment $assignment): RedirectResponse
    {
        Gate::forUser($request->user('linguist'))->authorize('respond', $assignment);
        $this->assignments->accept($assignment, $request->user('linguist'));

        return back()->with('status', 'Accepted. Start when you begin work.');
    }

    public function decline(DeclineAssignmentRequest $request, Assignment $assignment): RedirectResponse
    {
        $this->assignments->decline($assignment, $request->user('linguist'), $request->validated('reason'));

        return to_route('linguist.assignments.index')->with('status', 'Offer declined. Thanks for letting us know.');
    }

    public function start(Request $request, Assignment $assignment): RedirectResponse
    {
        Gate::forUser($request->user('linguist'))->authorize('work', $assignment);
        $this->assignments->start($assignment, $request->user('linguist'));

        return back()->with('status', 'Started. Upload your files when they are ready.');
    }

    public function upload(UploadDeliveryRequest $request, Assignment $assignment): RedirectResponse
    {
        $assignment->loadMissing('order');
        $this->assignments->upload($assignment, $request->user('linguist'), $request->file('file'), $request->kind());

        return back()->with('status', $request->kind()->label().' uploaded.');
    }

    public function removeUpload(Request $request, Assignment $assignment, OrderFile $file, OrderFileService $files): RedirectResponse
    {
        $linguist = $request->user('linguist');
        Gate::forUser($linguist)->authorize('work', $assignment);
        Gate::forUser($linguist)->authorize('delete', $file);
        $this->assignments->removeUpload($assignment, $file);

        return back()->with('status', 'File removed.');
    }

    public function deliver(Request $request, Assignment $assignment): RedirectResponse
    {
        Gate::forUser($request->user('linguist'))->authorize('work', $assignment);
        $this->assignments->deliver($assignment->loadMissing('order'), $request->user('linguist'));

        return back()->with('status', 'Delivered. We will review it and let you know.');
    }

    public function download(Request $request, OrderFile $file, OrderFileService $files): StreamedResponse
    {
        Gate::forUser($request->user('linguist'))->authorize('download', $file);

        return $files->download($file);
    }
}
