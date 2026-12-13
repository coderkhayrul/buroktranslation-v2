<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Finance;

use App\Enums\DiscountType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\FinanceIndexRequest;
use App\Http\Requests\Admin\Finance\StorePromoCodeRequest;
use App\Http\Requests\Admin\Finance\UpdatePromoCodeRequest;
use App\Models\PromoCode;
use App\Services\Pricing\PromoCodeAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PromoCodeController extends Controller
{
    public function __construct(private readonly PromoCodeAdminService $promos) {}

    public function index(FinanceIndexRequest $request): View
    {
        Gate::authorize('viewAny', PromoCode::class);

        return view('admin.promo-codes.index', [
            'promoCodes' => $this->promos->paginate($request->filters()),
            'counts' => $this->promos->counts(),
            'filters' => $request->filters(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', PromoCode::class);

        return view('admin.promo-codes.create', ['promoCode' => new PromoCode(['discount_type' => DiscountType::Percent, 'is_active' => true])]);
    }

    public function store(StorePromoCodeRequest $request): RedirectResponse
    {
        $promo = $this->promos->create($request->promoData(), $request->user('admin'));

        return to_route('admin.promo-codes.index')->with('status', "{$promo->code} created.");
    }

    public function edit(PromoCode $promoCode): View
    {
        Gate::authorize('update', $promoCode);

        return view('admin.promo-codes.edit', ['promoCode' => $promoCode]);
    }

    public function update(UpdatePromoCodeRequest $request, PromoCode $promoCode): RedirectResponse
    {
        $this->promos->update($promoCode, $request->promoData(), $request->user('admin'));

        return to_route('admin.promo-codes.index')->with('status', "{$promoCode->code} saved.");
    }

    public function destroy(Request $request, PromoCode $promoCode): RedirectResponse
    {
        Gate::authorize('delete', $promoCode);
        $this->promos->delete($promoCode, $request->user('admin'));

        return to_route('admin.promo-codes.index')->with('status', "{$promoCode->code} deleted.");
    }
}
