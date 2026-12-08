<?php

namespace App\Services\Equipment;

use App\Enums\EstadoEquipo;
use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Equipo;
use App\Models\HistorialEstadoEquipo;
use App\Models\Incidencia;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Availability\ServicioDisponibilidad;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Controla los cambios de estado del equipo y conserva el motivo y el responsable en su historial.
class ServicioEquipoEstado
{
    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioDisponibilidad $disponibilidad,
    ) {}

    public function registrarInicial(Equipo $equipos, Usuario $actor, string $motivo = 'Registro inicial del equipo'): HistorialEstadoEquipo
    {
        return HistorialEstadoEquipo::create([
            'equipo_id' => $equipos->id,
            'estado_anterior' => null,
            'estado_nuevo' => $equipos->estado->value,
            'motivo' => $motivo,
            'cambiado_por' => $actor->id,
        ]);
    }

    public function cambiarEstado(
        Equipo $equipos,
        EstadoEquipo $destino,
        ?string $motivo,
        Usuario $actor,
        bool $manual = true,
        ?string $contextoTipo = null,
        ?int $contextoId = null,
    ): Equipo {
        return DB::transaction(function () use ($equipos, $destino, $motivo, $actor, $manual, $contextoTipo, $contextoId): Equipo {
            $bloqueado = Equipo::query()->whereKey($equipos->getKey())->lockForUpdate()->firstOrFail();
            $actual = $bloqueado->estado;

            $permitido = $manual ? $actual->puedeCambiarManualmenteA($destino) : $actual->puedeCambiarA($destino);

            if (! $permitido) {
                throw ExcepcionReglaNegocio::transicionEstadoInvalida($actual->etiqueta(), $destino->etiqueta());
            }

            $motivo = $motivo === null ? null : trim($motivo);
            $motivo = $motivo === '' ? null : $motivo;

            if ($manual && $destino->requiereMotivoAlIngresar() && $motivo === null) {
                throw ValidationException::withMessages([
                    'motivo' => ['Debe indicar el motivo del cambio de estado.'],
                ]);
            }

            if ($destino === EstadoEquipo::Inactivo) {
                $compromisos = $this->disponibilidad->compromisosActivos($bloqueado);

                if ($compromisos !== []) {
                    throw ExcepcionReglaNegocio::equipoTieneCompromisos($compromisos);
                }
            }

            // Un equipo con incidencias abiertas o en revisión no vuelve a Disponible.
            if ($destino === EstadoEquipo::Disponible) {
                $abierto = Incidencia::query()->bloqueante()->where('equipo_id', $bloqueado->id)->orderBy('id')->get();

                if ($abierto->isNotEmpty()) {
                    throw ExcepcionReglaNegocio::equipoTieneIncidenciasAbiertas(
                        $abierto->map(fn (Incidencia $incidencia) => [
                            'id' => $incidencia->id,
                            'codigo' => $incidencia->codigo,
                            'estado' => $incidencia->estado->etiqueta(),
                        ])->all()
                    );
                }
            }

            $bloqueado->forceFill(['estado' => $destino->value, 'actualizado_por' => $actor->id])->save();

            HistorialEstadoEquipo::create([
                'equipo_id' => $bloqueado->id,
                'estado_anterior' => $actual->value,
                'estado_nuevo' => $destino->value,
                'motivo' => $motivo,
                'cambiado_por' => $actor->id,
                'tipo_contexto' => $contextoTipo,
                'contexto_id' => $contextoId,
            ]);

            $this->auditoria->registrar(
                'equipo.estado_cambiado',
                $bloqueado,
                ['estado' => $actual->value],
                ['estado' => $destino->value, 'motivo' => $motivo],
                $actor,
            );

            return $bloqueado;
        });
    }
}
