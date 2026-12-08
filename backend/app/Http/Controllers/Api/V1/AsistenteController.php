<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Asistente\ConsultarDisponibilidadAsistenteSolicitud;
use App\Http\Requests\Asistente\RegistrarSolicitudAsistenteSolicitud;
use App\Http\Requests\Asistente\SolicitudAsistente;
use App\Services\Asistente\ServicioCatalogoAsistente;
use App\Services\Asistente\ServicioSolicitudAsistente;
use Illuminate\Http\JsonResponse;

class AsistenteController extends Controller
{
    public function __construct(
        private readonly ServicioCatalogoAsistente $catalogo,
        private readonly ServicioSolicitudAsistente $solicitudes,
    ) {}

    public function categorias(SolicitudAsistente $solicitud): JsonResponse
    {
        return response()->json(['data' => $this->catalogo->categorias()]);
    }

    public function disponibilidad(ConsultarDisponibilidadAsistenteSolicitud $solicitud): JsonResponse
    {
        return response()->json([
            'data' => $this->catalogo->disponibilidad(
                $solicitud->string('consulta')->toString(),
                $solicitud->string('inicio')->toString(),
                $solicitud->string('fin')->toString(),
            ),
        ]);
    }

    public function store(RegistrarSolicitudAsistenteSolicitud $solicitud): JsonResponse
    {
        $resultado = $this->solicitudes->registrar(
            $solicitud->validated(),
            $solicitud->user(),
            (string) $solicitud->validated('clave_idempotencia'),
        );

        $codigo = $resultado['datos']['codigo'];

        return response()->json([
            'data' => $resultado['datos'],
            'duplicado' => $resultado['duplicado'],
            'message' => $resultado['duplicado']
                ? "Esta solicitud ya había sido registrada ({$codigo})."
                : "Su solicitud {$codigo} quedó registrada y será revisada por nuestro personal. Le contactaremos al teléfono indicado.",
        ], $resultado['duplicado'] ? 200 : 201);
    }
}
