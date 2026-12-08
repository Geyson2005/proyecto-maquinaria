<?php

namespace App\Services\Maintenance;

use App\Enums\EstadoEquipo;
use App\Enums\EstadoMantenimiento;
use App\Enums\TipoMantenimiento;
use App\Enums\MotivoIndisponibilidad;
use App\Enums\RolUsuario;
use App\Exceptions\ExcepcionReglaNegocio;
use App\Exceptions\ExcepcionReglaMantenimiento;
use App\Models\BloqueoDisponibilidad;
use App\Models\Equipo;
use App\Models\Incidencia;
use App\Models\Mantenimiento;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Availability\ServicioDisponibilidad;
use App\Services\Equipment\ServicioEquipoEstado;
use App\Services\Incidents\ServicioIncidencia;
use App\Services\Support\GeneradorCodigos;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ServicioMantenimiento
{
    private const CAMPOS_AUDITADOS = ['codigo', 'equipo_id', 'incidencia_id', 'tipo', 'estado', 'fecha_inicio', 'fecha_fin', 'tecnico_id'];

    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioDisponibilidad $disponibilidad,
        private readonly GeneradorCodigos $codigos,
        private readonly ServicioEquipoEstado $estados,
        private readonly ServicioIncidencia $incidencias,
    ) {}

    public function crear(array $datos, Usuario $actor): Mantenimiento
    {
        return DB::transaction(function () use ($datos, $actor): Mantenimiento {
            $inicio = (string) $datos['fecha_inicio'];
            $fin = $this->vacioANulo($datos['fecha_fin'] ?? null);

            if ($inicio < $this->disponibilidad->hoy()) {
                throw ValidationException::withMessages(['fecha_inicio' => ['La fecha de inicio no puede ser anterior a hoy.']]);
            }

            if ($fin !== null && $fin < $inicio) {
                throw ValidationException::withMessages(['fecha_fin' => ['La fecha de fin no puede ser anterior a la de inicio.']]);
            }

            $tecnico = Usuario::query()->find((int) $datos['tecnico_id']);

            if ($tecnico === null || ! $tecnico->esta_activo || ! $tecnico->tieneRol(RolUsuario::TecnicoMantenimiento, RolUsuario::Administrador)) {
                throw ValidationException::withMessages([
                    'tecnico_id' => ['Seleccione un técnico o administrador activo como responsable.'],
                ]);
            }

            $equipos = Equipo::query()->whereKey((int) $datos['equipo_id'])->lockForUpdate()->first();

            if ($equipos === null) {
                throw ValidationException::withMessages(['equipo_id' => ['El equipo seleccionado no existe.']]);
            }

            if ($equipos->estado === EstadoEquipo::Inactivo) {
                throw ExcepcionReglaMantenimiento::equipoNoAdmiteMantenimiento($equipos->estado->etiqueta());
            }

            $incidenciaId = null;

            if (! empty($datos['incidencia_id'])) {
                $incidencia = Incidencia::query()->find((int) $datos['incidencia_id']);

                if ($incidencia === null || $incidencia->equipo_id !== $equipos->id) {
                    throw ValidationException::withMessages(['incidencia_id' => ['La incidencia no corresponde al equipo seleccionado.']]);
                }

                $incidenciaId = $incidencia->id;
            }

            $conflictos = $this->conflictosDeBloqueo($equipos, $inicio, $fin);

            if ($conflictos !== []) {
                throw ExcepcionReglaNegocio::equipoNoDisponible($conflictos);
            }

            $mantenimiento = new Mantenimiento;
            $mantenimiento->fill([
                'equipo_id' => $equipos->id,
                'tipo' => TipoMantenimiento::from((string) $datos['tipo'])->value,
                'fecha_inicio' => $inicio,
                'fecha_fin' => $fin,
                'descripcion' => trim((string) $datos['descripcion']),
                'notas' => $this->vacioANulo($datos['notas'] ?? null),
                'tecnico_id' => $tecnico->id,
            ]);
            $mantenimiento->forceFill([
                'codigo' => $this->codigos->codigoMantenimiento(),
                'estado' => EstadoMantenimiento::Programado->value,
                'incidencia_id' => $incidenciaId,
                'creado_por' => $actor->id,
            ])->save();

            try {
                // Un punto de guardado propio: si PostgreSQL rechaza el cruce, la transacción externa sigue sana.
                DB::transaction(fn () => BloqueoDisponibilidad::create([
                    'equipo_id' => $equipos->id,
                    'fecha_inicio' => $inicio,
                    'fecha_fin' => $fin,
                    'mantenimiento_id' => $mantenimiento->id,
                ]));
            } catch (QueryException $e) {
                if (($e->errorInfo[0] ?? null) === '23P01') {
                    throw ExcepcionReglaNegocio::equipoNoDisponible($this->conflictosDeBloqueo($equipos, $inicio, $fin));
                }

                throw $e;
            }

            $this->auditoria->registrar('mantenimiento.creado', $mantenimiento, null, $this->auditoria->instantanea($mantenimiento, self::CAMPOS_AUDITADOS), $actor);

            return $mantenimiento;
        });
    }

    public function iniciar(Mantenimiento $mantenimiento, Usuario $actor): Mantenimiento
    {
        return DB::transaction(function () use ($mantenimiento, $actor): Mantenimiento {
            $bloqueado = Mantenimiento::query()->whereKey($mantenimiento->getKey())->lockForUpdate()->firstOrFail();

            if (! $bloqueado->estado->puedeIniciarse()) {
                throw ExcepcionReglaMantenimiento::noIniciable($bloqueado->estado->etiqueta());
            }

            $equipos = Equipo::query()->whereKey($bloqueado->equipo_id)->lockForUpdate()->firstOrFail();

            if (in_array($equipos->estado, [EstadoEquipo::Alquilado, EstadoEquipo::Inactivo], true)) {
                throw ExcepcionReglaMantenimiento::equipoNoAdmiteMantenimiento($equipos->estado->etiqueta());
            }

            if ($equipos->estado !== EstadoEquipo::Mantenimiento) {
                $this->estados->cambiarEstado(
                    $equipos,
                    EstadoEquipo::Mantenimiento,
                    "Mantenimiento {$bloqueado->codigo}",
                    $actor,
                    manual: false,
                    contextoTipo: 'mantenimiento',
                    contextoId: $bloqueado->id,
                );
            }

            $bloqueado->forceFill([
                'estado' => EstadoMantenimiento::EnCurso->value,
                'iniciado_en' => now(),
                'actualizado_por' => $actor->id,
            ])->save();

            $this->auditoria->registrar('mantenimiento.iniciado', $bloqueado, ['estado' => 'programado'], ['estado' => 'en_curso'], $actor);

            return $bloqueado;
        });
    }

    public function completar(Mantenimiento $mantenimiento, array $datos, Usuario $actor): Mantenimiento
    {
        return DB::transaction(function () use ($mantenimiento, $datos, $actor): Mantenimiento {
            $bloqueado = Mantenimiento::query()->whereKey($mantenimiento->getKey())->lockForUpdate()->firstOrFail();

            if (! $bloqueado->estado->puedeCompletarse()) {
                throw ExcepcionReglaMantenimiento::noCompletable($bloqueado->estado->etiqueta());
            }

            $notas = $this->vacioANulo($datos['notas_cierre'] ?? null);
            $siguiente = $this->vacioANulo($datos['fecha_proximo_mantenimiento'] ?? null);

            if ($siguiente !== null) {
                if ($bloqueado->tipo !== TipoMantenimiento::Preventivo) {
                    throw ValidationException::withMessages([
                        'fecha_proximo_mantenimiento' => ['Solo un mantenimiento preventivo tiene próxima fecha programada.'],
                    ]);
                }

                if ($siguiente <= $this->disponibilidad->hoy() || $siguiente <= $bloqueado->fecha_inicio->toDateString()) {
                    throw ValidationException::withMessages([
                        'fecha_proximo_mantenimiento' => ['La próxima fecha debe ser posterior a hoy.'],
                    ]);
                }
            }

            $equipos = Equipo::query()->whereKey($bloqueado->equipo_id)->lockForUpdate()->firstOrFail();

            if (filter_var($datos['resolver_incidencia'] ?? false, FILTER_VALIDATE_BOOLEAN) && $bloqueado->incidencia_id !== null) {
                $incidencia = Incidencia::query()->find($bloqueado->incidencia_id);

                if ($incidencia !== null && $incidencia->estado->bloqueaDisponibilidad()) {
                    $this->incidencias->resolver($incidencia, $notas ?? "Resuelta al completar el mantenimiento {$bloqueado->codigo}", $actor);
                }
            }

            $bloqueado->forceFill([
                'estado' => EstadoMantenimiento::Completado->value,
                'completado_en' => now(),
                'notas_cierre' => $notas,
                'fecha_proximo_mantenimiento' => $siguiente,
                'actualizado_por' => $actor->id,
            ])->save();

            BloqueoDisponibilidad::query()
                ->activo()
                ->where('mantenimiento_id', $bloqueado->id)
                ->update(['liberado_en' => now(), 'motivo_liberacion' => 'Mantenimiento completado']);

            $bloqueante = Incidencia::query()->bloqueante()->where('equipo_id', $equipos->id)->orderBy('id')->get();
            $liberado = false;

            if ($bloqueante->isEmpty() && $equipos->estado === EstadoEquipo::Mantenimiento) {
                $this->estados->cambiarEstado(
                    $equipos,
                    EstadoEquipo::Disponible,
                    "Mantenimiento {$bloqueado->codigo} completado",
                    $actor,
                    manual: false,
                    contextoTipo: 'mantenimiento',
                    contextoId: $bloqueado->id,
                );
                $liberado = true;
            }

            $lista = $bloqueante->map(fn (Incidencia $incidencia) => [
                'id' => $incidencia->id,
                'codigo' => $incidencia->codigo,
                'estado' => $incidencia->estado->etiqueta(),
            ])->all();

            $bloqueado->setAttribute('equipo_liberado', $liberado);
            $bloqueado->setAttribute('incidencias_bloqueantes', $lista);

            $this->auditoria->registrar(
                'mantenimiento.completado',
                $bloqueado,
                ['estado' => 'en_curso'],
                ['estado' => 'completado', 'equipo_liberado' => $liberado, 'fecha_proximo_mantenimiento' => $siguiente],
                $actor,
            );

            return $bloqueado;
        });
    }

    public function cancelar(Mantenimiento $mantenimiento, string $motivo, Usuario $actor): Mantenimiento
    {
        $motivo = trim($motivo);

        if ($motivo === '') {
            throw ValidationException::withMessages(['motivo' => ['Debe indicar el motivo de la cancelación.']]);
        }

        return DB::transaction(function () use ($mantenimiento, $motivo, $actor): Mantenimiento {
            $bloqueado = Mantenimiento::query()->whereKey($mantenimiento->getKey())->lockForUpdate()->firstOrFail();

            if (! $bloqueado->estado->puedeCancelarse()) {
                throw ExcepcionReglaMantenimiento::noCancelable($bloqueado->estado->etiqueta());
            }

            $bloqueado->forceFill([
                'estado' => EstadoMantenimiento::Cancelado->value,
                'cancelado_en' => now(),
                'cancelado_por' => $actor->id,
                'motivo_cancelacion' => $motivo,
                'actualizado_por' => $actor->id,
            ])->save();

            BloqueoDisponibilidad::query()
                ->activo()
                ->where('mantenimiento_id', $bloqueado->id)
                ->update(['liberado_en' => now(), 'motivo_liberacion' => Str::limit('Mantenimiento cancelado: '.$motivo, 250, '')]);

            $this->auditoria->registrar('mantenimiento.cancelado', $bloqueado, ['estado' => 'programado'], ['estado' => 'cancelado', 'motivo' => $motivo], $actor);

            return $bloqueado;
        });
    }

    private function conflictosDeBloqueo(Equipo $equipos, string $inicio, ?string $fin): array
    {
        return BloqueoDisponibilidad::query()
            ->activo()
            ->where('equipo_id', $equipos->id)
            ->superpuestos($inicio, $fin)
            ->orderBy('fecha_inicio')
            ->get()
            ->map(function (BloqueoDisponibilidad $bloqueo): array {
                $motivo = match (true) {
                    $bloqueo->detalle_reserva_id !== null => MotivoIndisponibilidad::Reservado,
                    $bloqueo->detalle_alquiler_id !== null => MotivoIndisponibilidad::Alquilado,
                    default => MotivoIndisponibilidad::Mantenimiento,
                };

                return [
                    'codigo' => $motivo->value,
                    'etiqueta' => $motivo->etiqueta(),
                    'desde' => $bloqueo->fecha_inicio->toDateString(),
                    'hasta' => $bloqueo->fecha_fin?->toDateString(),
                ];
            })
            ->all();
    }

    private function vacioANulo(mixed $valor): ?string
    {
        $valor = is_string($valor) ? trim($valor) : $valor;

        return $valor === null || $valor === '' ? null : (string) $valor;
    }
}