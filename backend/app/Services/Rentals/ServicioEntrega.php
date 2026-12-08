<?php

namespace App\Services\Rentals;

use App\Enums\EstadoAlquiler;
use App\Enums\EstadoDetalleAlquiler;
use App\Enums\EstadoEquipo;
use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Alquiler;
use App\Models\DetalleEntrega;
use App\Models\Entrega;
use App\Models\Equipo;
use App\Models\Incidencia;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Availability\ServicioDisponibilidad;
use App\Services\Equipment\ServicioEquipoEstado;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Comprueba qué equipos pueden salir y registra su entrega al cliente.
class ServicioEntrega
{
    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioDisponibilidad $disponibilidad,
        private readonly ServicioEquipoEstado $estados,
    ) {}

    public function registrar(Alquiler $alquiler, array $datos, Usuario $actor): Entrega
    {
        return DB::transaction(function () use ($alquiler, $datos, $actor): Entrega {
            $bloqueado = Alquiler::query()->whereKey($alquiler->getKey())->lockForUpdate()->firstOrFail();

            if (! $bloqueado->estado->aceptaEntregas()) {
                throw ExcepcionReglaNegocio::alquilerNoEntregable($bloqueado->estado->etiqueta());
            }

            $fecha = (string) $datos['fecha_entrega'];

            if ($fecha > $this->disponibilidad->hoy()) {
                throw ValidationException::withMessages(['fecha_entrega' => ['La fecha de entrega no puede ser futura.']]);
            }

            if ($fecha < $bloqueado->fecha_inicio->toDateString()) {
                throw ValidationException::withMessages([
                    'fecha_entrega' => ['La fecha de entrega no puede ser anterior al inicio del alquiler.'],
                ]);
            }

            $detalles = $bloqueado->detalles()->with('equipos:id,codigo,nombre')->lockForUpdate()->get()->keyBy('equipo_id');
            $seleccionado = [];

            foreach ($datos['detalles'] as $linea) {
                $detalleAlquiler = $detalles->get((int) $linea['equipo_id']);

                if ($detalleAlquiler === null) {
                    $codigo = Equipo::query()->whereKey((int) $linea['equipo_id'])->value('codigo') ?? (string) $linea['equipo_id'];

                    throw ExcepcionReglaNegocio::equipoNoPerteneceAlquiler((string) $codigo);
                }

                if ($detalleAlquiler->estado !== EstadoDetalleAlquiler::PendienteEntrega) {
                    throw ExcepcionReglaNegocio::detalleYaEntregado($detalleAlquiler->equipos->codigo);
                }

                $seleccionado[] = [$detalleAlquiler, $linea];
            }

            $equipoIds = array_map(fn (array $par) => $par[0]->equipo_id, $seleccionado);
            $equipos = Equipo::query()->whereIn('id', $equipoIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $conIncidencias = array_flip(
                Incidencia::query()->bloqueante()->whereIn('equipo_id', $equipoIds)->pluck('equipo_id')->map(fn ($id) => (int) $id)->all()
            );

            // Reviso el estado actual después de bloquear los equipos para evitar entregas simultáneas.
            $noEntregables = [];

            foreach ($seleccionado as [$detalleAlquiler]) {
                $detalle = $equipos->get($detalleAlquiler->equipo_id);

                if ($detalle->estado !== EstadoEquipo::Disponible || isset($conIncidencias[$detalle->id])) {
                    $noEntregables[] = [
                        'equipo_id' => $detalle->id,
                        'codigo' => $detalle->codigo,
                        'nombre' => $detalle->nombre,
                        'motivo' => isset($conIncidencias[$detalle->id]) ? 'Tiene una incidencia abierta.' : "Estado actual: {$detalle->estado->etiqueta()}.",
                    ];
                }
            }

            if ($noEntregables !== []) {
                throw ExcepcionReglaNegocio::equipoNoEntregable($noEntregables);
            }

            $entrega = new Entrega;
            $entrega->fill([
                'fecha_entrega' => $fecha,
                'nombre_receptor' => $this->vacioANulo($datos['nombre_receptor'] ?? null),
                'notas' => $this->vacioANulo($datos['notas'] ?? null),
            ]);
            $entrega->forceFill(['alquiler_id' => $bloqueado->id, 'entregado_por' => $actor->id])->save();

            foreach ($seleccionado as [$detalleAlquiler, $linea]) {
                $detalleEntrega = new DetalleEntrega;
                $detalleEntrega->fill([
                    'condicion' => $linea['condicion'],
                    'accesorios' => $this->vacioANulo($linea['accesorios'] ?? null),
                    'observaciones' => $this->vacioANulo($linea['observaciones'] ?? null),
                ]);
                $detalleEntrega->forceFill(['entrega_id' => $entrega->id, 'detalle_alquiler_id' => $detalleAlquiler->id])->save();

                $detalleAlquiler->forceFill(['estado' => EstadoDetalleAlquiler::Entregado->value, 'fecha_entrega' => $fecha])->save();

                $this->estados->cambiarEstado(
                    $equipos->get($detalleAlquiler->equipo_id),
                    EstadoEquipo::Alquilado,
                    null,
                    $actor,
                    manual: false,
                    contextoTipo: 'alquiler',
                    contextoId: $bloqueado->id,
                );
            }

            // La entrega puede ser parcial; el alquiler pasa a activo cuando ya no quedan equipos pendientes.
            if (! $bloqueado->detalles()->where('estado', EstadoDetalleAlquiler::PendienteEntrega->value)->exists()) {
                $bloqueado->forceFill(['estado' => EstadoAlquiler::Activo->value, 'actualizado_por' => $actor->id])->save();
            }

            $this->auditoria->registrar('entrega.registrada', $entrega, null, [
                'alquiler_id' => $bloqueado->id,
                'codigo_alquiler' => $bloqueado->codigo,
                'ids_equipos' => $equipoIds,
                'estado_alquiler' => $bloqueado->estado->value,
            ], $actor);

            return $entrega;
        });
    }

    private function vacioANulo(mixed $valor): ?string
    {
        $valor = is_string($valor) ? trim($valor) : $valor;

        return $valor === null || $valor === '' ? null : (string) $valor;
    }
}
