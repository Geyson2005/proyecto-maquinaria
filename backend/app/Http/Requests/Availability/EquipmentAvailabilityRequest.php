<?php

namespace App\Http\Requests\Availability;

use App\Models\Equipment;


class EquipmentAvailabilityRequest extends AvailabilityQueryRequest
{
    public function authorize(): bool
    {
        $equipment = $this->route('equipment');

        return $equipment instanceof Equipment
            && ($this->user()?->can('viewAvailability', $equipment) ?? false);
    }

    public function rules(): array
    {
        return $this->rangeRules();
    }
}