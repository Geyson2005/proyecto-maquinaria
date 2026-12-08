<?php

namespace App\Services\Rentals;

use App\Enums\EstadoAlquiler;
use App\Enums\EstadoDetalleAlquiler;
use App\Enums\EstadoEquipo;
use App\Enums\ResultadoDevolucion;
use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Alquiler;
use App\Models\BloqueoDisponibilidad;
use App\Models\DetalleDevolucion;
use App\Models\DevolucionAlquiler;
use App\Models\Equipo;
use App\Models\Incidencia;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Availability\ServicioDisponibilidad;
use App\Services\Equipment\ServicioEquipoEstado;
use App\Services\Incidents\ServicioIncidencia;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Registra los equipos que regresan y actualiza su disponibilidad según la condición de devolución.
class ServicioDevolucion
{
    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioDisponibilidad $disponibilidad,
        private readonly ServicioEquipoEstado $estados,
        private readonly ServicioIncidencia $incidencias,
    ) {}

    public function registrar(Alquiler $alquiler, array $datos, Usuario $actor): DevolucionAlquiler
    {
        return DB::transaction(function () use ($alquiler, $datos, $actor): DevolucionAlquiler {
            $bloqueado = Alquiler::query()->whereKey($alquiler->getKey())->lockForUpdate()->firstOrFail();

            if (! $bloqueado->estado->aceptaDevoluciones()) {
                throw ExcepcionReglaNegocio::alquilerNoDevuelto($bloqueado->estado->etiqueta());
            }

            $fecha = (string) $datos['fecha_devolucion'];

            if ($fecha > $this->disponibilidad->hoy()) {
                throw ValidationException::withMessages(['fecha_devolucion' => ['La fecha real de devolución no puede ser futura.']]);
            }

            // Primero reviso todos los equipos; si uno no cumple, la devolución completa se revierte.
            $detalles = $bloqueado->detalles()->with('equipos:id,codigo,nombre')->lockForUpdate()->get()->keyBy('equipo_id');
            $seleccionado = [];

            foreach (array_values($datos['detalles']) as $indice => $linea) {
                $detalleAlquiler = $detalles->get((int) $linea['equipo_id']);

                if ($detalleAlquiler === null) {
                    $codigo = Equipo::query()->whereKey((int) $linea['equipo_id'])->value('codigo') ?? (string) $linea['equipo_id'];

                    throw ExcepcionReglaNegocio::equipoNoPerteneceAlquiler((string) $codigo);
                }

                if ($detalleAlquiler->estado === EstadoDetalleAlquiler::Devuelto) {
                    throw ExcepcionReglaNegocio::detalleYaDevuelto($detalleAlquiler->equipos->codigo);
                }

                if (! $detalleAlquiler->estado->puedeDevolverse()) {
                    throw ExcepcionReglaNegocio::alquilerNoDevuelto($detalleAlquiler->estado->etiqueta());
                }

                if ($detalleAlquiler->fecha_entrega !== null && $fecha < $detalleAlquiler->fecha_entrega->toDateString()) {
                    throw ValidationException::withMessages([
                        'fecha_devolucion' => ['La fecha real de devolución no puede ser anterior a la entrega.'],
                    ]);
                }

                $resultado = ResultadoDevolucion::from((string) $linea['resultado']);
                $dano = $this->vacioANulo($linea['descripcion_dano'] ?? null);
                $faltantes = $this->vacioANulo($linea['elementos_faltantes'] ?? null);

                if ($resultado->requiereReporteDano() && $dano === null && $faltantes === null) {
                    throw ValidationException::withMessages([
                        "detalles.{$indice}.descripcion_dano" => ['Describa el daño o los faltantes del equipo.'],
                    ]);
                }

                if ($resultado === ResultadoDevolucion::Bueno && ($dano !== null || $faltantes !== null)) {
                    throw ValidationException::withMessages([
                        "detalles.{$indice}.resultado" => ['Un equipo en buen estado no puede tener daños ni faltantes.'],
                    ]);
                }

                $seleccionado[] = [$detalleAlquiler, $linea, $resultado, $dano, $faltantes];
            }

            $equipoIds = array_map(fn (array $fila) => $fila[0]->equipo_id, $seleccionado);
            $equipos = Equipo::query()->whereIn('id', $equipoIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $conIncidencias = array_flip(
                Incidencia::query()->bloqueante()->whereIn('equipo_id', $equipoIds)->pluck('equipo_id')->map(fn ($id) => (int) $id)->all()
            );

            $devolucion = new DevolucionAlquiler;
            $devolucion->fill(['fecha_devolucion' => $fecha, 'notas' => $this->vacioANulo($datos['notas'] ?? null)]);
            $devolucion->forceFill(['alquiler_id' => $bloqueado->id, 'registrado_por' => $actor->id])->save();

            foreach ($seleccionado as [$detalleAlquiler, $linea, $resultado, $dano, $faltantes]) {
                $detalleDevolucion = new DetalleDevolucion;
                $detalleDevolucion->fill([
                    'condicion' => $linea['condicion'],
                    'resultado' => $resultado->value,
                    'accesorios' => $this->vacioANulo($linea['accesorios'] ?? null),
                    'elementos_faltantes' => $faltantes,
                    'descripcion_dano' => $dano,
                    'observaciones' => $this->vacioANulo($linea['observaciones'] ?? null),
                ]);
                $detalleDevolucion->forceFill(['devolucion_alquiler_id' => $devolucion->id, 'detalle_alquiler_id' => $detalleAlquiler->id])->save();

                $detalleAlquiler->forceFill(['estado' => EstadoDetalleAlquiler::Devuelto->value, 'fecha_devolucion' => $fecha])->save();

                BloqueoDisponibilidad::query()
                    ->activo()
                    ->where('detalle_alquiler_id', $detalleAlquiler->id)
                    ->update(['liberado_en' => now(), 'motivo_liberacion' => 'Equipo devuelto']);

                $destino = $resultado->estadoDestino();
                $motivo = match ($resultado) {
                    ResultadoDevolucion::Bueno => null,
                    ResultadoDevolucion::RequiereMantenimiento => 'Devolución: requiere mantenimiento',
                    ResultadoDevolucion::Danado => 'Devolución con daños o faltantes',
                };

                // Una devolución en buen estado no elimina una incidencia que sigue abierta.
                if ($destino === EstadoEquipo::Disponible && isset($conIncidencias[$detalleAlquiler->equipo_id])) {
                    $destino = EstadoEquipo::Mantenimiento;
                    $motivo = 'Devolución: el equipo tiene incidencias abiertas';
                }

                $this->estados->cambiarEstado(
                    $equipos->get($detalleAlquiler->equipo_id),
                    $destino,
                    $motivo,
                    $actor,
                    manual: false,
                    contextoTipo: 'alquiler',
                    contextoId: $bloqueado->id,
                );

                if ($resultado->creaIncidencia()) {
                    $this->incidencias->reportarDesdeDevolucion($detalleDevolucion, $bloqueado, $detalleAlquiler->equipo_id, $dano, $faltantes, $actor);
                }
            }

            // El alquiler termina cuando ya regresaron todos sus equipos, aunque se hayan devuelto por partes.
            if (! $bloqueado->detalles()->where('estado', '<>', EstadoDetalleAlquiler::Devuelto->value)->exists()) {
                $bloqueado->forceFill([
                    'estado' => EstadoAlquiler::Finalizado->value,
                    'completado_en' => now(),
                    'actualizado_por' => $actor->id,
                ])->save();
            }

            $this->auditoria->registrar('devolucion_alquiler.registrada', $devolucion, null, [
                'alquiler_id' => $bloqueado->id,
                'codigo_alquiler' => $bloqueado->codigo,
                'ids_equipos' => $equipoIds,
                'estado_alquiler' => $bloqueado->estado->value,
            ], $actor);

            return $devolucion;
        });
    }

    private function vacioANulo(mixed $valor): ?string
    {
        $valor = is_string($valor) ? trim($valor) : $valor;

        return $valor === null || $valor === '' ? null : (string) $valor;
    }
}
