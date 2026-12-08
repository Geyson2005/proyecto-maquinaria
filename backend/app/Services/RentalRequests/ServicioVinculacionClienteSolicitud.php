<?php

namespace App\Services\RentalRequests;

use App\Enums\EstadoSolicitud;
use App\Exceptions\ExcepcionReglaAsistente;
use App\Models\Cliente;
use App\Models\SolicitudAlquiler;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Customers\ServicioCliente;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServicioVinculacionClienteSolicitud
{
    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioCliente $clientes,
    ) {}

    public function vincular(SolicitudAlquiler $solicitud, array $datos, Usuario $actor): SolicitudAlquiler
    {
        return DB::transaction(function () use ($solicitud, $datos, $actor): SolicitudAlquiler {
            $bloqueada = SolicitudAlquiler::query()->whereKey($solicitud->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($bloqueada->estado, [EstadoSolicitud::Pendiente, EstadoSolicitud::Aprobada], true)) {
                throw ExcepcionReglaAsistente::solicitudNoVinculable($bloqueada->estado->etiqueta());
            }

            if ($bloqueada->cliente_id !== null) {
                throw ExcepcionReglaAsistente::solicitudConCliente();
            }

            $creada = false;

            if (! empty($datos['cliente_id'])) {
                $cliente = Cliente::query()->find((int) $datos['cliente_id']);

                if ($cliente === null) {
                    throw ValidationException::withMessages(['cliente_id' => ['El cliente seleccionado no existe.']]);
                }

                if (! $cliente->esta_activo) {
                    throw ValidationException::withMessages(['cliente_id' => ['El cliente seleccionado está desactivado.']]);
                }
            } else {
                if (blank($bloqueada->prospecto_nombre) || blank($bloqueada->prospecto_documento) || blank($bloqueada->prospecto_telefono)) {
                    throw ValidationException::withMessages([
                        'crear_cliente' => ['La solicitud no tiene los datos del solicitante necesarios para crear el cliente.'],
                    ]);
                }

                $cliente = $this->clientes->crear(array_filter([
                    'tipo_documento' => (string) $datos['tipo_documento'],
                    'numero_documento' => $bloqueada->prospecto_documento,
                    'nombre' => $bloqueada->prospecto_nombre,
                    'telefono' => $bloqueada->prospecto_telefono,
                    'email' => $bloqueada->prospecto_email,
                ], fn ($value) => $value !== null), $actor);

                $creada = true;
            }

            $bloqueada->forceFill(['cliente_id' => $cliente->id, 'actualizado_por' => $actor->id])->save();

            $this->auditoria->registrar(
                'solicitud_alquiler.cliente_vinculado',
                $bloqueada,
                ['cliente_id' => null],
                ['cliente_id' => $cliente->id, 'cliente_creado' => $creada],
                $actor,
            );

            return $bloqueada;
        });
    }
}
