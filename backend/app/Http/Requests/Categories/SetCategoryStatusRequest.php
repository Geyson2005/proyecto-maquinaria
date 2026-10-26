<?php

namespace App\Http\Requests\Categories;

use App\Models\EquipmentCategory;
use Illuminate\Foundation\Http\FormRequest;

class SetCategoryStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        return $category instanceof EquipmentCategory
            && ($this->user()?->can('changeStatus', $category) ?? false);
    }

    
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }
}