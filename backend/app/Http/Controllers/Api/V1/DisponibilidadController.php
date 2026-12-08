<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Availability\ConsultaDisponibilidadSolicitud;
use App\Http\Requests\Availability\EquipoCalendarioSolicitud;
use App\Http\Requests\Availability\EquipoDisponibilidadSolicitud;
use App\Http\Resources\DisponibilidadRecurso;
use App\Models\Equipo;
use App\Services\Availability\ServicioDisponibilidad;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

// Recibe el periodo de consulta y devuelve la disponibilidad calculada de los equipos.
class DisponibilidadController extends Controller
{
    public function __construct(private readonly ServicioDisponibilidad $disponibilidad) {}

    public function index(ConsultaDisponibilidadSolicitud $solicitud): AnonymousResourceCollection
    {
        $resultados = $this->disponibilidad->consultar(
            $solicitud->string('inicio')->toString(),
            $solicitud->string('fin')->toString(),
            [
                'categoria_id' => $solicitud->input('categoria_id'),
                'equipo_id' => $solicitud->input('equipo_id'),
                'busqueda' => $solicitud->terminoBusqueda(),
                'disponibilidad' => $solicitud->input('disponibilidad') ?? 'all',
            ],
            $solicitud->porPagina(),
        );

        return DisponibilidadRecurso::collection($resultados->withQueryString());
    }

    public function equipos(EquipoDisponibilidadSolicitud $solicitud, Equipo $equipos): JsonResponse
    {
        $equipos->loadMissing('categoria:id,nombre');

        return response()->json([
            'data' => $this->disponibilidad->paraEquipo(
                $equipos,
                $solicitud->string('inicio')->toString(),
                $solicitud->string('fin')->toString(),
            ),
        ]);
    }

    public function calendario(EquipoCalendarioSolicitud $solicitud, Equipo $equipos): JsonResponse
    {
        return response()->json([
            'data' => $this->disponibilidad->calendario($equipos, $solicitud->string('mes')->toString()),
        ]);
    }
}
