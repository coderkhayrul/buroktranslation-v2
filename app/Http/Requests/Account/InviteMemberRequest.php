<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use App\Enums\TeamRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** An owner or admin invites someone to the business account. */
class InviteMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks access to the order, invoice or team
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email:rfc', 'max:190'],
            'role' => ['required', Rule::in(array_map(fn (TeamRole $r): string => $r->value, TeamRole::invitable()))],
        ];
    }

    public function role(): TeamRole
    {
        return TeamRole::from((string) $this->validated('role'));
    }
}
