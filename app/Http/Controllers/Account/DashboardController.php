<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Services\Account\AccountOrderService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AccountOrderService $orders): View
    {
        $customer = $request->user('web');

        return view('account.dashboard', ['customer' => $customer, ...$orders->overview($customer)]);
    }
}
