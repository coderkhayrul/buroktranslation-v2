<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Customers;

use App\Enums\CustomerStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Customers\CustomerIndexRequest;
use App\Http\Requests\Admin\Customers\UpdateCustomerStatusRequest;
use App\Models\User;
use App\Services\Customers\CustomerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(private readonly CustomerService $customers) {}

    public function index(CustomerIndexRequest $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('viewAny', User::class);

        return view('admin.customers.index', [
            'customers' => $this->customers->paginate($request->filters()),
            'counts' => $this->customers->counts(),
            'filters' => $request->filters(),
        ]);
    }

    public function show(User $customer): View
    {
        Gate::forUser(auth('admin')->user())->authorize('view', $customer);
        $customer->load(['businessAccount', 'reviews' => fn ($q) => $q->latest()->limit(5)->with('order:id,number')]);

        return view('admin.customers.show', [
            'customer' => $customer,
            'stats' => $this->customers->stats($customer),
            'orders' => $this->customers->orders($customer),
        ]);
    }

    public function status(UpdateCustomerStatusRequest $request, User $customer): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('manage', $customer);
        $this->customers->setStatus($customer, $request->status(), $request->validated('reason'), $request->user('admin'));

        return back()->with('status', $request->status() === CustomerStatus::Suspended
            ? "{$customer->email} is suspended and signed out."
            : "{$customer->email} can sign in again.");
    }
}
