<?php

namespace App\Http\Requests\Equipment;

use App\Enums\HistoryEventType;
use App\Http\Requests\ListRequest;
use App\Models\Equipment;
use Illuminate\Validation\Rule;

class ListEquipmentHistoryRequest extends ListRequest
{
    public function authorize(): bool
    {
        $equipment = $this->route('equipment');

        return $equipment instanceof Equipment
            && ($this->user()?->can('viewHistory', $equipment) ?? false);
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'type' => ['nullable', Rule::in(HistoryEventType::values())],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
    }
}