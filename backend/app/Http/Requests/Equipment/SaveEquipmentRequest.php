<?php

namespace App\Http\Requests\Equipment;

use App\Models\Equipment;
use App\Models\EquipmentCategory;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


class SaveEquipmentRequest extends FormRequest
{
    private function target(): ?Equipment
    {
        $target = $this->route('equipment');

        return $target instanceof Equipment ? $target : null;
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
            : $actor->can('create', Equipment::class);
    }

    protected function prepareForValidation(): void
    {
        $clean = [];

        foreach (['code', 'name', 'brand', 'model', 'serial_number', 'description', 'location'] as $field) {
            if (is_string($this->input($field))) {
                $clean[$field] = trim($this->input($field));
            }
        }

        if (isset($clean['code'])) {
            $clean['code'] = strtoupper($clean['code']);
        }

        if (($clean['serial_number'] ?? null) === '') {
            $clean['serial_number'] = null;
        }

        $this->merge($clean);
    }

    
    public function rules(): array
    {
        $target = $this->target();

        return [
            'code' => [
                'required', 'string', 'min:3', 'max:30', 'regex:/^[A-Za-z0-9._-]+$/',
                $this->uniqueIgnoringCase('code', 'Ya existe un equipo con ese código.', $target),
            ],
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'category_id' => [
                'required', 'integer', Rule::exists('equipment_categories', 'id'),
                function (string $attribute, mixed $value, Closure $fail) use ($target): void {
                    if ($target !== null && (int) $value === $target->category_id) {
                        return;
                    }

                    $category = EquipmentCategory::query()->find($value);

                    if ($category !== null && ! $category->is_active) {
                        $fail('La categoría seleccionada está desactivada.');
                    }
                },
            ],
            'brand' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'serial_number' => [
                'nullable', 'string', 'max:100',
                $this->uniqueIgnoringCase('serial_number', 'Ya existe un equipo con ese número de serie.', $target),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'location' => ['required', 'string', 'max:150'],
            'daily_rate' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
        ];
    }

    private function uniqueIgnoringCase(string $column, string $message, ?Equipment $target): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($column, $message, $target): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            $exists = Equipment::query()
                ->whereRaw("lower({$column}) = ?", [mb_strtolower($value)])
                ->when($target !== null, fn ($query) => $query->where('id', '!=', $target->id))
                ->exists();

            if ($exists) {
                $fail($message);
            }
        };
    }
}