<?php

namespace App\Http\Requests\Users;

use App\Enums\UserRole;
use App\Http\Requests\ListRequest;
use App\Models\User;
use Illuminate\Validation\Rule;

class ListUsersRequest extends ListRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', User::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'role' => ['nullable', Rule::in(array_column(UserRole::cases(), 'value'))],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }
}
