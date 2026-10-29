<?php

namespace App\Http\Requests\Equipment;

use App\Enums\EquipmentStatus;
use App\Http\Requests\ListRequest;
use App\Models\Equipment;
use Illuminate\Validation\Rule;

class ListEquipmentRequest extends ListRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Equipment::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'category_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', Rule::in(EquipmentStatus::values())],
        ]);
    }
}