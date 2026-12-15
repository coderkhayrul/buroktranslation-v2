<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Orders;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Orders\QuoteIndexRequest;
use App\Http\Requests\Admin\Orders\UpdateShipmentRequest;
use App\Models\Shipment;
use App\Services\Orders\ShipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(private readonly ShipmentService $shipments) {}

    public function index(QuoteIndexRequest $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('viewAny', Shipment::class);
        $filters = $request->filters();

        return view('admin.shipping.index', [
            'shipments' => $this->shipments->paginate($filters),
            'counts' => $this->shipments->counts(),
            'filters' => $filters,
        ]);
    }

    public function edit(Request $request, Shipment $shipment): View
    {
        Gate::forUser($request->user('admin'))->authorize('view', $shipment);

        return view('admin.shipping.edit', [
            'shipment' => $shipment->load('order'),
            'next' => $this->shipments->nextStatuses($shipment),
        ]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->shipments->update($shipment->load('order'), $request->validated(), $request->user('admin'));

        return to_route('admin.shipping.edit', $shipment)->with('status', 'Shipment saved.');
    }
}
