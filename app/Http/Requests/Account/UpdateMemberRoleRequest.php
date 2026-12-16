<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use App\Enums\TeamRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** An owner or admin changes a teammate's role. */
class UpdateMemberRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks access to the order, invoice or team
    }

    public function rules(): array
    {
        return ['role' => ['required', Rule::in(array_map(fn (TeamRole $r): string => $r->value, TeamRole::invitable()))]];
    }

    public function role(): TeamRole
    {
        return TeamRole::from((string) $this->validated('role'));
    }
}
