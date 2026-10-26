<?php

namespace App\Http\Requests\Categories;

use App\Models\EquipmentCategory;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Alta (POST) y edición (PUT/PATCH) de categorías.
 */
class SaveCategoryRequest extends FormRequest
{
    private function target(): ?EquipmentCategory
    {
        $target = $this->route('category');

        return $target instanceof EquipmentCategory ? $target : null;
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
            : $actor->can('create', EquipmentCategory::class);
    }

    protected function prepareForValidation(): void
    {
        $clean = [];

        foreach (['name', 'description'] as $field) {
            if (is_string($this->input($field))) {
                $clean[$field] = trim($this->input($field));
            }
        }

        $this->merge($clean);
    }

    
    public function rules(): array
    {
        $target = $this->target();

        return [
            'name' => [
                'required', 'string', 'min:3', 'max:100',
                function (string $attribute, mixed $value, Closure $fail) use ($target): void {
                    $exists = EquipmentCategory::query()
                        ->whereRaw('lower(name) = ?', [mb_strtolower(trim((string) $value))])
                        ->when($target !== null, fn ($query) => $query->where('id', '!=', $target->id))
                        ->exists();

                    if ($exists) {
                        $fail('Ya existe una categoría con ese nombre.');
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}