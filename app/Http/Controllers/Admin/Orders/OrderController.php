<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Orders;

use App\Enums\LinguistStatus;
use App\Enums\OrderFileKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Orders\AssignOrderRequest;
use App\Http\Requests\Admin\Orders\DeliverOrderRequest;
use App\Http\Requests\Admin\Orders\OrderIndexRequest;
use App\Http\Requests\Admin\Orders\OrderTextRequest;
use App\Http\Requests\Admin\Orders\RescheduleOrderRequest;
use App\Http\Requests\Admin\Orders\UploadOrderFileRequest;
use App\Models\Linguist;
use App\Models\Order;
use App\Services\Linguist\LinguistProfileService;
use App\Services\Orders\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(OrderIndexRequest $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('viewAny', Order::class);
        $filters = $request->filters();

        return view('admin.orders.index', [
            'orders' => $this->orders->paginate($filters),
            'counts' => $this->orders->counts(),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Order $order, LinguistProfileService $profiles): View
    {
        Gate::forUser($request->user('admin'))->authorize('view', $order);
        $order->load([
            'source:id,name_en', 'target:id,name_en', 'shipment', 'quote:id,reference', 'user:id,name,email',
            'files' => fn ($q) => $q->latest(),
            'notes' => fn ($q) => $q->latest()->with('admin:id,name'),
            'assignments' => fn ($q) => $q->latest()->with('linguist:id,first_name,last_name'),
            'payments' => fn ($q) => $q->latest(),
        ]);

        // Linguists who translate this pair, for the assign form.
        $linguists = $order->source_language_id === null ? collect() : Linguist::query()
            ->where('status', LinguistStatus::Approved->value)
            ->whereHas('languagePairs', fn ($q) => $q->where('source_language_id', $order->source_language_id)->where('target_language_id', $order->target_language_id))
            ->orderByDesc('is_available')->orderBy('first_name')->get();

        return view('admin.orders.show', [
            'order' => $order,
            'sourceFiles' => $order->files->where('kind', OrderFileKind::Source),
            'workFiles' => $order->files->where('kind', '!=', OrderFileKind::Source),
            'activeAssignment' => $order->assignments->first(fn ($a) => $a->status->isActive()),
            'linguists' => $linguists,
            'loads' => $linguists->mapWithKeys(fn (Linguist $l): array => [$l->id => $profiles->weeklyLoad($l)]),
        ]);
    }

    public function advance(Request $request, Order $order): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('manage', $order);
        $this->orders->advance($order, $request->user('admin'));

        return back()->with('status', "Order moved to {$order->status->label()}.");
    }

    public function deliver(DeliverOrderRequest $request, Order $order): RedirectResponse
    {
        $this->orders->deliver($order, $request->validated('files'), $request->user('admin'));

        return back()->with('status', 'Delivered. The customer can download the files from the tracking page.');
    }

    public function revision(OrderTextRequest $request, Order $order): RedirectResponse
    {
        $this->orders->requestRevision($order, $request->user('admin'), $request->validated('body'), $request->boolean('from_customer'));

        return back()->with('status', 'Revision requested. The order is back in translation.');
    }

    public function cancel(OrderTextRequest $request, Order $order): RedirectResponse
    {
        $this->orders->cancel($order, $request->user('admin'), $request->validated('body'));

        return back()->with('status', $order->isPaid() ? 'Order cancelled. Refund the payment from Finance -> Payments if needed.' : 'Order cancelled.');
    }

    public function note(OrderTextRequest $request, Order $order): RedirectResponse
    {
        $this->orders->addNote($order, $request->user('admin'), $request->validated('body'));

        return back()->with('status', 'Note added.');
    }

    public function upload(UploadOrderFileRequest $request, Order $order): RedirectResponse
    {
        $this->orders->uploadDeliverable($order, $request->file('file'), $request->kind(), $request->user('admin'));

        return back()->with('status', $request->kind()->label().' uploaded. Choose it when you deliver the order.');
    }

    public function assign(AssignOrderRequest $request, Order $order): RedirectResponse
    {
        $assignment = $this->orders->assign(
            $order,
            Linguist::query()->findOrFail($request->validated('linguist_id')),
            $request->assignmentData(),
            $request->user('admin'),
            $request->reassignReason(),
        );

        return back()->with('status', 'Offer sent to '.$assignment->linguist->fullName().'.');
    }

    public function reschedule(RescheduleOrderRequest $request, Order $order): RedirectResponse
    {
        $this->orders->reschedule($order, $request->dueAt(), $request->user('admin'));

        return back()->with('status', 'Due date changed.');
    }
}
