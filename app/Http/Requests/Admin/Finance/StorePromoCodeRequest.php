<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Finance;

use App\Enums\DiscountType;
use App\Models\PromoCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Promo code form. Dates are entered in the display time zone and stored in UTC.
 * Money is entered in dollars ("10" or "10.50").
 */
class StorePromoCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('create', PromoCode::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => mb_strtoupper(trim((string) $this->input('code'))),
            'description' => trim((string) $this->input('description')) ?: null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $percent = $this->input('discount_type') === DiscountType::Percent->value;

        return [
            'code' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('promo_codes', 'code')->ignore($this->route('promo_code'))],
            'description' => ['nullable', 'string', 'max:255'],
            'discount_type' => ['required', Rule::enum(DiscountType::class)],
            'discount_value' => ['required', 'numeric', 'decimal:0,2', 'gt:0', $percent ? 'max:100' : 'max:100000'],
            'min_subtotal' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
            'max_discount' => ['nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:100000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'max_redemptions' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Use capital letters, numbers, - and _ only.',
            'discount_value.max' => $this->input('discount_type') === DiscountType::Percent->value ? 'A percentage can be at most 100.' : 'That discount is too large.',
            'expires_at.after' => 'The end date must be after the start date.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $promo = $this->route('promo_code');

                if ($promo instanceof PromoCode && filled($this->input('max_redemptions')) && (int) $this->input('max_redemptions') < $promo->redemptions_count) {
                    $validator->errors()->add('max_redemptions', "This code has already been used {$promo->redemptions_count} times.");
                }
            },
        ];
    }

    /** @return array<string, mixed> */
    public function promoData(): array
    {
        $data = $this->validated();
        $tz = (string) config('app.display_timezone', 'UTC');

        foreach (['starts_at', 'expires_at'] as $date) {
            $data[$date] = filled($data[$date] ?? null) ? Carbon::parse($data[$date], $tz)->utc() : null;
        }

        foreach (['discount_value', 'min_subtotal', 'max_discount'] as $money) {
            $data[$money] = filled($data[$money] ?? null) ? number_format((float) $data[$money], 2, '.', '') : null;
        }

        if ($data['discount_type'] === DiscountType::Fixed->value) {
            $data['max_discount'] = null; // only meaningful for percentages
        }

        return $data;
    }
}
