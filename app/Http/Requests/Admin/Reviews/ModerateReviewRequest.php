<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Reviews;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Approve, hide, feature or unfeature a review. */
class ModerateReviewRequest extends FormRequest
{
    public const ACTIONS = ['approve', 'hide', 'feature', 'unfeature'];

    public function authorize(): bool
    {
        return true; // the controller checks the policy
    }

    public function rules(): array
    {
        return ['action' => ['required', Rule::in(self::ACTIONS)]];
    }
}
