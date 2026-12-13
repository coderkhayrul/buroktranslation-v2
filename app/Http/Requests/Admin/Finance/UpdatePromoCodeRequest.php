<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Finance;

class UpdatePromoCodeRequest extends StorePromoCodeRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('update', $this->route('promo_code'));
    }
}
