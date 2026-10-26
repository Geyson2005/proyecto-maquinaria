<?php

namespace App\Http\Requests\Customers;

use App\Enums\DocumentType;
use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Alta (POST) y edición (PUT/PATCH) de clientes.
 */
class SaveCustomerRequest extends FormRequest
{
    private function target(): ?Customer
    {
        $target = $this->route('customer');

        return $target instanceof Customer ? $target : null;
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
            : $actor->can('create', Customer::class);
    }

    protected function prepareForValidation(): void
    {
        $clean = [];

        foreach (['name', 'contact_name', 'phone', 'address', 'document_number'] as $field) {
            if (is_string($this->input($field))) {
                $clean[$field] = trim($this->input($field));
            }
        }

        if (is_string($this->input('email'))) {
            $clean['email'] = Str::lower(trim($this->input('email')));
        }

        if (isset($clean['document_number']) && in_array($this->input('document_type'), ['ce', 'passport'], true)) {
            $clean['document_number'] = Str::upper($clean['document_number']);
        }

        $this->merge($clean);
    }

    
    public function rules(): array
    {
        $type = $this->input('document_type');

        $pattern = match ($type) {
            'dni' => '/^\d{8}$/',
            'ruc' => '/^\d{11}$/',
            'ce' => '/^[A-Za-z0-9]{9,12}$/',
            'passport' => '/^[A-Za-z0-9]{6,12}$/',
            default => null,
        };

        $numberRules = ['required', 'string', 'max:20'];

        if ($pattern !== null) {
            $numberRules[] = 'regex:'.$pattern;
        }

        $numberRules[] = Rule::unique('customers', 'document_number')
            ->where('document_type', $type)
            ->ignore($this->target()?->id);

        return [
            'document_type' => ['required', Rule::enum(DocumentType::class)],
            'document_number' => $numberRules,
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'document_number.regex' => 'El número de documento no cumple el formato del tipo seleccionado.',
            'document_number.unique' => 'Ya existe un cliente con ese tipo y número de documento.',
        ];
    }
}