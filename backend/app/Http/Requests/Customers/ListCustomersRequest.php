<?php

namespace App\Http\Requests\Customers;

use App\Enums\DocumentType;
use App\Http\Requests\ListRequest;
use App\Models\Customer;
use Illuminate\Validation\Rule;

class ListCustomersRequest extends ListRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Customer::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'is_active' => ['nullable', 'boolean'],
            'document_type' => ['nullable', Rule::enum(DocumentType::class)],
        ]);
    }
}
