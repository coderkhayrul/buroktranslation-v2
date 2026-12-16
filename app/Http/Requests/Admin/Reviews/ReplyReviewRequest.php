<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Reviews;

use Illuminate\Foundation\Http\FormRequest;

/** The team's public reply under a review (empty removes it). */
class ReplyReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks the policy
    }

    public function rules(): array
    {
        return ['reply' => ['nullable', 'string', 'max:2000']];
    }
}
