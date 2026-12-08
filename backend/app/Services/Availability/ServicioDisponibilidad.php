<?php

namespace App\Services\Availability;

use App\Enums\EstadoDetalleAlquiler;
use App\Enums\EstadoEquipo;
use App\Enums\MotivoIndisponibilidad;
use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\BloqueoDisponibilidad;
use App\Models\DetalleAlquiler;
use App\Models\Equipo;
use App\Models\Incidencia;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

// Reúne el estado del equipo, las incidencias y los bloqueos para saber si puede alquilarse en un periodo.
class ServicioDisponibilidad
{
    private const ORIGENES = ['detalle_reserva_id', 'detalle_alquiler_id', 'mantenimiento_id'];

    private ?array $incidenciaEquipoIds = null;

    public function hoy(): string
    {
        return Carbon::today(config('maquinaria.zona_horaria'))->toDateString();
    }

    public function maximoDiasRango(): int
    {
        return max(1, (int) config('maquinaria.maximo_dias_rango_disponibilidad'));
    }

    public function consultar(string $inicio, string $fin, array $filtros, int $porPagina): LengthAwarePaginator
    {
        $hoy = $this->hoy();
        $busqueda = $filtros['busqueda'] ?? null;
        $disponibilidad = $filtros['disponibilidad'] ?? 'all';

        $paginador = Equipo::query()
            ->with('categoria:id,nombre')
            ->when(! empty($filtros['categoria_id']), fn ($q) => $q->where('categoria_id', (int) $filtros['categoria_id']))
            ->when(! empty($filtros['equipo_id']), fn ($q) => $q->whereKey((int) $filtros['equipo_id']))
            ->when($busqueda !== null, fn ($q) => $q->where(fn ($interna) => $interna
                ->where('nombre', 'ilike', $busqueda)
                ->orWhere('codigo', 'ilike', $busqueda)
                ->orWhere('marca', 'ilike', $busqueda)
                ->orWhere('modelo', 'ilike', $busqueda)))
            ->when($disponibilidad === 'indisponible', fn ($q) => $q->where(
                fn ($interna) => $this->aplicarIndisponibilidad($interna, $inicio, $fin, $hoy)
            ))
            ->when($disponibilidad === 'disponible', fn ($q) => $q->whereNot(
                fn ($interna) => $this->aplicarIndisponibilidad($interna, $inicio, $fin, $hoy)
            ))
            ->orderByRaw('lower(codigo)')
            ->orderBy('id')
            ->paginate($porPagina);

        $ids = $paginador->getCollection()->pluck('id')->all();

        // Una sola consulta de bloqueos y una de incidencias para toda la página (evita N+1).
        $bloqueos = $this->bloqueosPara($ids, $inicio, $fin)->groupBy('equipo_id');
        $this->incidenciaEquipoIds = $this->idsEquiposConIncidenciasAbiertas($ids);

        try {
            $paginador->setCollection(
                $paginador->getCollection()->map(
                    fn (Equipo $equipos) => $this->resultado($equipos, $inicio, $fin, $bloqueos->get($equipos->id, collect()))
                )
            );
        } finally {
            $this->incidenciaEquipoIds = null;
        }

        return $paginador;
    }

    public function paraEquipo(Equipo $equipos, string $inicio, ?string $fin): array
    {
        return $this->resultado($equipos, $inicio, $fin, $this->bloqueosPara([$equipos->id], $inicio, $fin));
    }

    public function motivosPara(Equipo $equipos, string $inicio, ?string $fin, ?Collection $bloqueos = null): array
    {
        $bloqueos ??= $this->bloqueosPara([$equipos->id], $inicio, $fin);

        $motivosBloqueo = [];
        $codigosBloqueo = [];

        foreach ($bloqueos as $bloqueo) {
            $motivo = $this->motivoBloqueo($bloqueo);
            $codigosBloqueo[] = $motivo->value;
            $motivosBloqueo[] = $this->datos($motivo, $bloqueo->fecha_inicio->toDateString(), $bloqueo->fecha_fin?->toDateString());
        }

        $extra = [];

        foreach ($this->motivosEstadoPara($equipos, $inicio, $fin) as $motivo) {
            if (! in_array($motivo['codigo'], $codigosBloqueo, true)) {
                $extra[] = $motivo;
            }
        }

        return array_merge($extra, $motivosBloqueo);
    }

    public function motivosEstadoPara(Equipo $equipos, string $inicio, ?string $fin): array
    {
        $hoy = $this->hoy();
        $motivos = [];

        $estado = $this->motivoEstado($equipos->estado, $inicio, $fin, $hoy);

        if ($estado !== null) {
            $motivos[] = $this->datos($estado);
        }

        $terminaHoyODespues = $fin === null || $fin >= $hoy;

        if ($terminaHoyODespues && $this->tieneIncidenciaBloqueante($equipos->id)) {
            $motivos[] = $this->datos(MotivoIndisponibilidad::IncidenciaAbierta);
        }

        return $motivos;
    }

    public function crearBloqueo(Equipo $equipos, string $inicio, ?string $fin, string $origenColumna, int $origenId): BloqueoDisponibilidad
    {
        if (! in_array($origenColumna, self::ORIGENES, true)) {
            throw new InvalidArgumentException("Origen de bloqueo desconocido: {$origenColumna}");
        }

        if ($fin !== null && $fin < $inicio) {
            throw new InvalidArgumentException('La fecha final no puede ser anterior a la inicial.');
        }

        try {
            return DB::transaction(function () use ($equipos, $inicio, $fin, $origenColumna, $origenId): BloqueoDisponibilidad {
                $bloqueado = Equipo::query()->whereKey($equipos->getKey())->lockForUpdate()->firstOrFail();

                $conflictos = $this->buscarConflictos($bloqueado, $inicio, $fin);

                if ($conflictos !== []) {
                    throw ExcepcionReglaNegocio::equipoNoDisponible($conflictos);
                }

                return BloqueoDisponibilidad::create([
                    'equipo_id' => $bloqueado->id,
                    'fecha_inicio' => $inicio,
                    'fecha_fin' => $fin,
                    $origenColumna => $origenId,
                ]);
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23P01') {
                throw ExcepcionReglaNegocio::equipoNoDisponible($this->motivosPara($equipos, $inicio, $fin));
            }

            throw $e;
        }
    }

    public function compromisosActivos(Equipo $equipos): array
    {
        $hoy = $this->hoy();

        return BloqueoDisponibilidad::query()
            ->activo()
            ->where('equipo_id', $equipos->id)
            ->where(fn ($q) => $q->whereNotNull('detalle_reserva_id')->orWhereNotNull('detalle_alquiler_id'))
            ->where(fn ($q) => $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $hoy))
            ->orderBy('fecha_inicio')
            ->get()
            ->map(function (BloqueoDisponibilidad $bloqueo): array {
                $motivo = $this->motivoBloqueo($bloqueo);

                return [
                    'bloqueo_id' => $bloqueo->id,
                    'tipo' => $motivo === MotivoIndisponibilidad::Reservado ? 'reserva' : 'alquiler',
                    'etiqueta' => $motivo->etiqueta(),
                    'desde' => $bloqueo->fecha_inicio->toDateString(),
                    'hasta' => $bloqueo->fecha_fin?->toDateString(),
                ];
            })
            ->all();
    }

    public function estadosEfectivos(Collection $equipos): array
    {
        $disponibleIds = $equipos
            ->filter(fn (Equipo $detalle) => $detalle->estado === EstadoEquipo::Disponible)
            ->pluck('id')
            ->all();

        $reservado = $disponibleIds === [] ? [] : BloqueoDisponibilidad::query()
            ->activo()
            ->whereIn('equipo_id', $disponibleIds)
            ->where(function ($consulta): void {
                $consulta->whereNotNull('detalle_reserva_id')
                    ->orWhereIn(
                        'detalle_alquiler_id',
                        DetalleAlquiler::query()->select('id')->where('estado', EstadoDetalleAlquiler::PendienteEntrega->value)
                    );
            })
            ->whereRaw('periodo @> ?::date', [$this->hoy()])
            ->pluck('equipo_id')
            ->all();

        $mapear = [];

        foreach ($equipos as $detalle) {
            $mapear[$detalle->id] = in_array($detalle->id, $reservado, true) ? 'reservado' : $detalle->estado->value;
        }

        return $mapear;
    }

    public function calendario(Equipo $equipos, string $mes): array
    {
        $primero = Carbon::createFromFormat('!Y-m', $mes)->startOfMonth();
        $mesInicio = $primero->toDateString();
        $mesFin = $primero->copy()->endOfMonth()->toDateString();

        $bloqueos = $this->bloqueosPara([$equipos->id], $mesInicio, $mesFin)
            ->map(function (BloqueoDisponibilidad $bloqueo) use ($mesInicio, $mesFin): array {
                $motivo = $this->motivoBloqueo($bloqueo);
                $inicio = $bloqueo->fecha_inicio->toDateString();
                $fin = $bloqueo->fecha_fin?->toDateString();

                return [
                    'tipo' => match ($motivo) {
                        MotivoIndisponibilidad::Reservado => 'reserva',
                        MotivoIndisponibilidad::Alquilado => 'alquiler',
                        default => 'mantenimiento',
                    },
                    'etiqueta' => $motivo->etiqueta(),
                    'inicio' => max($inicio, $mesInicio),
                    'fin' => $fin === null ? $mesFin : min($fin, $mesFin),
                    'sin_fecha_fin' => $fin === null,
                ];
            })
            ->values()
            ->all();

        return ['mes' => $mes, 'inicio' => $mesInicio, 'fin' => $mesFin, 'bloqueos' => $bloqueos];
    }

    protected function buscarConflictos(Equipo $equipos, string $inicio, ?string $fin): array
    {
        return $this->motivosPara($equipos, $inicio, $fin);
    }

    private function bloqueosPara(array $equipoIds, string $inicio, ?string $fin): Collection
    {
        if ($equipoIds === []) {
            return collect();
        }

        return BloqueoDisponibilidad::query()
            ->activo()
            ->whereIn('equipo_id', $equipoIds)
            ->superpuestos($inicio, $fin)
            ->orderBy('fecha_inicio')
            ->get();
    }

    private function idsEquiposConIncidenciasAbiertas(array $equipoIds): array
    {
        if ($equipoIds === []) {
            return [];
        }

        return array_flip(
            Incidencia::query()
                ->bloqueante()
                ->whereIn('equipo_id', $equipoIds)
                ->pluck('equipo_id')
                ->map(fn ($id) => (int) $id)
                ->all()
        );
    }

    private function tieneIncidenciaBloqueante(int $equipoId): bool
    {
        if ($this->incidenciaEquipoIds !== null) {
            return isset($this->incidenciaEquipoIds[$equipoId]);
        }

        return Incidencia::query()->bloqueante()->where('equipo_id', $equipoId)->exists();
    }

    private function resultado(Equipo $equipos, string $inicio, ?string $fin, Collection $bloqueos): array
    {
        $motivos = $this->motivosPara($equipos, $inicio, $fin, $bloqueos);

        return [
            'equipos' => [
                'id' => $equipos->id,
                'codigo' => $equipos->codigo,
                'nombre' => $equipos->nombre,
                'categoria' => $equipos->categoria === null
                    ? null
                    : ['id' => $equipos->categoria->id, 'nombre' => $equipos->categoria->nombre],
                'estado' => $equipos->estado->value,
                'etiqueta_estado' => $equipos->estado->etiqueta(),
            ],
            'disponible' => $motivos === [],
            'motivos' => $motivos,
        ];
    }

    private function motivoEstado(EstadoEquipo $estado, string $inicio, ?string $fin, string $hoy): ?MotivoIndisponibilidad
    {
        $terminaHoyODespues = $fin === null || $fin >= $hoy;

        return match ($estado) {
            EstadoEquipo::Inactivo => MotivoIndisponibilidad::Inactivo,
            EstadoEquipo::Mantenimiento => $terminaHoyODespues ? MotivoIndisponibilidad::Mantenimiento : null,
            EstadoEquipo::Danado => $terminaHoyODespues ? MotivoIndisponibilidad::Danado : null,
            EstadoEquipo::Alquilado => ($inicio <= $hoy && $terminaHoyODespues) ? MotivoIndisponibilidad::Alquilado : null,
            EstadoEquipo::Disponible => null,
        };
    }

    private function motivoBloqueo(BloqueoDisponibilidad $bloqueo): MotivoIndisponibilidad
    {
        return match (true) {
            $bloqueo->detalle_reserva_id !== null => MotivoIndisponibilidad::Reservado,
            $bloqueo->detalle_alquiler_id !== null => MotivoIndisponibilidad::Alquilado,
            default => MotivoIndisponibilidad::Mantenimiento,
        };
    }

    private function datos(MotivoIndisponibilidad $motivo, ?string $desde = null, ?string $a = null): array
    {
        return ['codigo' => $motivo->value, 'etiqueta' => $motivo->etiqueta(), 'desde' => $desde, 'hasta' => $a];
    }

    private function aplicarIndisponibilidad($consulta, string $inicio, string $fin, string $hoy): void
    {
        $consulta->where('estado', EstadoEquipo::Inactivo->value);

        if ($fin >= $hoy) {
            $consulta->orWhereIn('estado', [EstadoEquipo::Mantenimiento->value, EstadoEquipo::Danado->value]);

            $consulta->orWhereExists(function ($subconsulta): void {
                $subconsulta->selectRaw('1')
                    ->from('incidencias')
                    ->whereColumn('incidencias.equipo_id', 'equipos.id')
                    ->whereIn('incidencias.estado', ['abierta', 'en_revision']);
            });
        }

        if ($inicio <= $hoy && $fin >= $hoy) {
            $consulta->orWhere('estado', EstadoEquipo::Alquilado->value);
        }

        $consulta->orWhereExists(function ($subconsulta) use ($inicio, $fin): void {
            $subconsulta->selectRaw('1')
                ->from('bloqueos_disponibilidad')
                ->whereColumn('bloqueos_disponibilidad.equipo_id', 'equipos.id')
                ->whereNull('bloqueos_disponibilidad.liberado_en')
                ->whereRaw("bloqueos_disponibilidad.periodo && daterange(?::date, ?::date, '[]')", [$inicio, $fin]);
        });
    }
}
