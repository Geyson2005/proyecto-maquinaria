<?php

namespace App\Services\Incidents;

use App\Enums\EstadoEquipo;
use App\Enums\EstadoIncidencia;
use App\Enums\GravedadIncidencia;
use App\Enums\TipoIncidencia;
use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Alquiler;
use App\Models\DetalleDevolucion;
use App\Models\Equipo;
use App\Models\Incidencia;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Equipment\ServicioEquipoEstado;
use App\Services\Support\GeneradorCodigos;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Gestiona el reporte, la revisión y la resolución de incidencias que afectan a los equipos.
class ServicioIncidencia
{
    private const CAMPOS_AUDITADOS = ['codigo', 'equipo_id', 'alquiler_id', 'detalle_devolucion_id', 'tipo', 'gravedad', 'estado', 'origen'];

    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly GeneradorCodigos $generadorCodigos,
        private readonly ServicioEquipoEstado $estados,
    ) {}

    public function reportar(array $datos, Usuario $actor): Incidencia
    {
        return DB::transaction(function () use ($datos, $actor): Incidencia {
            $equipos = Equipo::query()->findOrFail((int) $datos['equipo_id']);

            $incidencia = $this->construir(
                $equipos->id,
                TipoIncidencia::from((string) $datos['tipo']),
                GravedadIncidencia::from((string) $datos['gravedad']),
                (string) $datos['descripcion'],
                Incidencia::SOURCE_MANUAL,
                null,
                null,
                $actor,
            );

            $this->auditoria->registrar('incidencia.creada', $incidencia, null, $this->auditoria->instantanea($incidencia, self::CAMPOS_AUDITADOS), $actor);

            return $incidencia;
        });
    }

    public function reportarDesdeDevolucion(DetalleDevolucion $detalleDevolucion, Alquiler $alquiler, int $equipoId, ?string $dano, ?string $faltantes, Usuario $actor): Incidencia
    {
        $partes = array_filter([
            $dano !== null ? "Daño: {$dano}" : null,
            $faltantes !== null ? "Faltantes: {$faltantes}" : null,
        ]);

        $incidencia = $this->construir(
            $equipoId,
            $dano !== null ? TipoIncidencia::Dano : TipoIncidencia::PiezaFaltante,
            $dano !== null ? GravedadIncidencia::Alta : GravedadIncidencia::Media,
            implode("\n", $partes),
            Incidencia::SOURCE_RETURN,
            $alquiler->id,
            $detalleDevolucion->id,
            $actor,
        );

        $this->auditoria->registrar('incidencia.creada', $incidencia, null, $this->auditoria->instantanea($incidencia, self::CAMPOS_AUDITADOS), $actor);

        return $incidencia;
    }

    public function revisar(Incidencia $incidencia, Usuario $actor): Incidencia
    {
        return DB::transaction(function () use ($incidencia, $actor): Incidencia {
            $bloqueado = Incidencia::query()->whereKey($incidencia->getKey())->lockForUpdate()->firstOrFail();

            if (! $bloqueado->estado->puedeCambiarA(EstadoIncidencia::EnRevision)) {
                throw ExcepcionReglaNegocio::transicionIncidenciaInvalida($bloqueado->estado->etiqueta(), EstadoIncidencia::EnRevision->etiqueta());
            }

            $bloqueado->forceFill([
                'estado' => EstadoIncidencia::EnRevision->value,
                'revisado_por' => $actor->id,
                'revisado_en' => now(),
            ])->save();

            $equipos = Equipo::query()->findOrFail($bloqueado->equipo_id);

            if ($equipos->estado === EstadoEquipo::Danado) {
                $this->estados->cambiarEstado(
                    $equipos,
                    EstadoEquipo::Mantenimiento,
                    "Incidencia {$bloqueado->codigo} en revisión",
                    $actor,
                    manual: false,
                    contextoTipo: 'incidencia',
                    contextoId: $bloqueado->id,
                );
            }

            $this->auditoria->registrar('incidencia.revisada', $bloqueado, ['estado' => 'abierta'], ['estado' => 'en_revision'], $actor);

            return $bloqueado;
        });
    }

    public function resolver(Incidencia $incidencia, string $notas, Usuario $actor): Incidencia
    {
        $notas = trim($notas);

        if ($notas === '') {
            throw ValidationException::withMessages(['notas_resolucion' => ['Indique las notas de la resolución.']]);
        }

        return DB::transaction(function () use ($incidencia, $notas, $actor): Incidencia {
            $bloqueado = Incidencia::query()->whereKey($incidencia->getKey())->lockForUpdate()->firstOrFail();
            $previo = $bloqueado->estado;

            if (! $previo->puedeCambiarA(EstadoIncidencia::Resuelta)) {
                throw ExcepcionReglaNegocio::transicionIncidenciaInvalida($previo->etiqueta(), EstadoIncidencia::Resuelta->etiqueta());
            }

            $bloqueado->forceFill([
                'estado' => EstadoIncidencia::Resuelta->value,
                'notas_resolucion' => $notas,
                'resuelto_por' => $actor->id,
                'resuelto_en' => now(),
            ])->save();

            $this->auditoria->registrar(
                'incidencia.resuelta',
                $bloqueado,
                ['estado' => $previo->value],
                ['estado' => 'resuelta', 'notas_resolucion' => $notas],
                $actor,
            );

            return $bloqueado;
        });
    }

    private function construir(
        int $equipoId,
        TipoIncidencia $tipo,
        GravedadIncidencia $gravedad,
        string $descripcion,
        string $origen,
        ?int $alquilerId,
        ?int $devolucionDetalleId,
        Usuario $actor,
    ): Incidencia {
        $descripcion = trim($descripcion);

        if ($descripcion === '') {
            throw ValidationException::withMessages(['descripcion' => ['Describa la incidencia.']]);
        }

        $incidencia = new Incidencia;
        $incidencia->fill([
            'equipo_id' => $equipoId,
            'tipo' => $tipo->value,
            'gravedad' => $gravedad->value,
            'descripcion' => $descripcion,
        ]);
        $incidencia->forceFill([
            'codigo' => $this->generadorCodigos->codigoIncidencia(),
            'estado' => EstadoIncidencia::Abierta->value,
            'origen' => $origen,
            'alquiler_id' => $alquilerId,
            'detalle_devolucion_id' => $devolucionDetalleId,
            'reportado_por' => $actor->id,
        ])->save();

        return $incidencia;
    }
}
