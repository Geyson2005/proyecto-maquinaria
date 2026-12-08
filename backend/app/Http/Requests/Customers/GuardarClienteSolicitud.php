<?php

namespace App\Http\Requests\Customers;

use App\Enums\TipoDocumento;
use App\Models\Cliente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

// Valida los datos y permisos de la operación «guardar cliente» antes de llegar al controlador.
class GuardarClienteSolicitud extends FormRequest
{
    private function destino(): ?Cliente
    {
        $destino = $this->route('cliente');

        return $destino instanceof Cliente ? $destino : null;
    }

    public function authorize(): bool
    {
        $actor = $this->user();
        $destino = $this->destino();

        if ($actor === null) {
            return false;
        }

        return $destino !== null
            ? $actor->can('update', $destino)
            : $actor->can('create', Cliente::class);
    }

    protected function prepareForValidation(): void
    {
        $limpiar = [];

        foreach (['nombre', 'nombre_contacto', 'telefono', 'direccion', 'numero_documento'] as $campo) {
            if (is_string($this->input($campo))) {
                $limpiar[$campo] = trim($this->input($campo));
            }
        }

        if (is_string($this->input('email'))) {
            $limpiar['email'] = Str::lower(trim($this->input('email')));
        }

        if (isset($limpiar['numero_documento']) && in_array($this->input('tipo_documento'), ['ce', 'pasaporte'], true)) {
            $limpiar['numero_documento'] = Str::upper($limpiar['numero_documento']);
        }

        $this->merge($limpiar);
    }

    public function rules(): array
    {
        $tipo = $this->input('tipo_documento');

        $patron = match ($tipo) {
            'dni' => '/^\d{8}$/',
            'ruc' => '/^\d{11}$/',
            'ce' => '/^[A-Za-z0-9]{9,12}$/',
            'pasaporte' => '/^[A-Za-z0-9]{6,12}$/',
            default => null,
        };

        $reglasNumero = ['required', 'string', 'max:20'];

        if ($patron !== null) {
            $reglasNumero[] = 'regex:'.$patron;
        }

        $reglasNumero[] = Rule::unique('clientes', 'numero_documento')
            ->where('tipo_documento', $tipo)
            ->ignore($this->destino()?->id);

        return [
            'tipo_documento' => ['required', Rule::enum(TipoDocumento::class)],
            'numero_documento' => $reglasNumero,
            'nombre' => ['required', 'string', 'min:3', 'max:150'],
            'nombre_contacto' => ['nullable', 'string', 'max:150'],
            'telefono' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'notas' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'numero_documento.regex' => 'El número de documento no cumple el formato del tipo seleccionado.',
            'numero_documento.unique' => 'Ya existe un cliente con ese tipo y número de documento.',
        ];
    }
}
