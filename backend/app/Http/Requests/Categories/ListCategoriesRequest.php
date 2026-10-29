<?php

namespace App\Http\Requests\Categories;

use App\Http\Requests\ListRequest;
use App\Models\EquipmentCategory;

class ListCategoriesRequest extends ListRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', EquipmentCategory::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'is_active' => ['nullable', 'boolean'],
        ]);
    }
}
