<?php

declare(strict_types=1);

namespace App\Http\Requests\Linguist;

use App\Enums\PayoutMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Bank, PayPal or Payoneer details. Changing them asks for the current password. */
class UpdatePayoutMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('linguist') !== null;
    }

    public function rules(): array
    {
        $rules = [
            'payout_method' => ['required', Rule::enum(PayoutMethod::class)],
            'current_password' => ['required', 'string', 'current_password:linguist'],
        ];

        $method = PayoutMethod::tryFrom((string) $this->input('payout_method'));
        foreach (($method?->fields() ?? []) as $key => [, $max, $type]) {
            $rules["details.$key"] = ['required', 'string', 'max:'.$max, ...($type === 'email' ? ['email:rfc'] : [])];
        }

        return $rules;
    }

    public function attributes(): array
    {
        $method = PayoutMethod::tryFrom((string) $this->input('payout_method'));

        return collect($method?->fields() ?? [])->mapWithKeys(fn (array $f, string $key): array => ["details.$key" => mb_strtolower($f[0])])->all();
    }

    public function messages(): array
    {
        return ['current_password.current_password' => 'That password is not correct.'];
    }

    public function payoutMethod(): PayoutMethod
    {
        return PayoutMethod::from($this->validated('payout_method'));
    }

    /** @return array<string, string> */
    public function details(): array
    {
        return array_map(fn ($v): string => trim((string) $v), array_intersect_key((array) $this->validated('details', []), $this->payoutMethod()->fields()));
    }
}
