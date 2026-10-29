<?php

namespace App\Http\Requests\Availability;

use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;

class EquipmentCalendarRequest extends FormRequest
{

    // se verifica que el usuario puede ver la disponibilidad de ese equipo
    public function authorize(): bool
    {
        $equipment = $this->route('equipment');

        return $equipment instanceof Equipment
            && ($this->user()?->can('viewAvailability', $equipment) ?? false);
    }

    // se verifica que el mes es válido
    public function rules(): array
    {
        return [
            'month' => ['required', 'date_format:Y-m'],
        ];
    }

    
    public function messages(): array
    {
        return [
            'month.required' => 'Indique el mes que desea consultar.',
            'month.date_format' => 'El mes debe tener el formato AAAA-MM.',
        ];
    }
}