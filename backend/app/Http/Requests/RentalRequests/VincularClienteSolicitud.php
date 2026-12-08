<?php

namespace App\Http\Requests\RentalRequests;

use App\Enums\TipoDocumento;
use App\Models\SolicitudAlquiler;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VincularClienteSolicitud extends FormRequest
{
    private const PATRONES_DOCUMENTO = [
        'dni' => '/^\d{8}$/',
        'ruc' => '/^\d{11}$/',
        'ce' => '/^[A-Za-z0-9]{9,12}$/',
        'pasaporte' => '/^[A-Za-z0-9]{6,12}$/',
    ];

    public function authorize(): bool
    {
        $destino = $this->route('solicitud_alquiler');

        return $destino instanceof SolicitudAlquiler && ($this->user()?->can('update', $destino) ?? false);
    }

    public function rules(): array
    {
        return [
            'cliente_id' => ['nullable', 'integer', Rule::exists('clientes', 'id')],
            'crear_cliente' => ['nullable', 'boolean'],
            'tipo_documento' => ['nullable', Rule::enum(TipoDocumento::class)],
        ];
    }

    public function withValidator(Validator $validador): void
    {
        $validador->after(function (Validator $validador): void {
            if ($validador->errors()->isNotEmpty()) {
                return;
            }

            $tieneCliente = $this->filled('cliente_id');
            $creaCliente = $this->boolean('crear_cliente');

            if ($tieneCliente === $creaCliente) {
                $validador->errors()->add('cliente_id', 'Indique un cliente existente o elija crear uno nuevo con los datos del solicitante.');

                return;
            }

            if (! $creaCliente) {
                return;
            }

            $tipo = (string) $this->input('tipo_documento');

            if ($tipo === '') {
                $validador->errors()->add('tipo_documento', 'Indique el tipo de documento del solicitante.');

                return;
            }

            $destino = $this->route('solicitud_alquiler');
            $documento = $destino instanceof SolicitudAlquiler ? (string) $destino->prospecto_documento : '';

            if (preg_match(self::PATRONES_DOCUMENTO[$tipo], $documento) !== 1) {
                $validador->errors()->add('tipo_documento', 'El documento del solicitante no corresponde al tipo de documento elegido.');
            }
        });
    }
}
