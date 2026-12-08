<?php

namespace App\Services\Equipment;

use App\Enums\TipoEventoHistorial;
use App\Models\Equipo;
use App\Models\HistorialEstadoEquipo;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

// Consulta el historial del equipo y aplica los filtros de fecha usando la zona horaria del sistema.
class ServicioEquipoHistorial
{
    public function paginar(Equipo $equipos, array $filtros, int $porPagina): LengthAwarePaginator
    {
        $tipo = $filtros['tipo'] ?? null;
        $zonaHoraria = config('maquinaria.zona_horaria');
        $almacenamiento = config('app.timezone');

        $consulta = HistorialEstadoEquipo::query()
            ->with('responsableCambio:id,nombre')
            ->where('equipo_id', $equipos->id);

        if ($tipo !== null && $tipo !== TipoEventoHistorial::CambioEstado->value) {
            $consulta->whereRaw('1 = 0');
        }

        if (! empty($filtros['desde'])) {
            $consulta->where('created_at', '>=', Carbon::parse($filtros['desde'], $zonaHoraria)->startOfDay()->setTimezone($almacenamiento));
        }

        if (! empty($filtros['hasta'])) {
            $consulta->where('created_at', '<=', Carbon::parse($filtros['hasta'], $zonaHoraria)->endOfDay()->setTimezone($almacenamiento));
        }

        return $consulta->orderByDesc('created_at')->orderByDesc('id')->paginate($porPagina);
    }
}
