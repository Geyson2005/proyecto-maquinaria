<?php

namespace App\Http\Requests\Equipment;

use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeEquipmentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $equipment = $this->route('equipment');

        return $equipment instanceof Equipment
            && ($this->user()?->can('changeStatus', $equipment) ?? false);
    }

    
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['available', 'maintenance', 'inactive'])],
            'reason' => [
                'nullable', 'string', 'max:500',
                Rule::requiredIf(fn () => in_array($this->input('status'), ['maintenance', 'inactive'], true)),
            ],
        ];
    }


    public function messages(): array
    {
        return [
            'reason.required' => 'Debe indicar el motivo del cambio de estado.',
            'status.in' => 'El estado solicitado no se puede establecer manualmente.',
        ];
    }
}