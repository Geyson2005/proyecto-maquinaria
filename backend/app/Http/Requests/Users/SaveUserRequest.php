<?php

namespace App\Http\Requests\Users;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Alta (POST) y edición (PUT/PATCH) de usuarios.
 */
class SaveUserRequest extends FormRequest
{
    private function target(): ?User
    {
        $target = $this->route('user');

        return $target instanceof User ? $target : null;
    }

    public function authorize(): bool
    {
        $actor = $this->user();
        $target = $this->target();

        if ($actor === null) {
            return false;
        }

        return $target !== null
            ? $actor->can('update', $target)
            : $actor->can('create', User::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'email' => is_string($this->input('email')) ? Str::lower(trim($this->input('email'))) : $this->input('email'),
        ]);
    }

    
    public function rules(): array
    {
        $target = $this->target();

        $rules = [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($target?->id),
            ],
            'role' => ['required', Rule::in(UserRole::internalValues())],
        ];

        if ($target === null) {
            $rules['password'] = ['required', 'string', Password::min(8)->letters()->numbers()];
        }

        return $rules;
    }
}