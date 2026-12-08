<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentalRequests\VincularClienteSolicitud;
use App\Http\Resources\SolicitudAlquilerRecurso;
use App\Models\SolicitudAlquiler;
use App\Services\RentalRequests\ServicioVinculacionClienteSolicitud;

class VincularClienteSolicitudController extends Controller
{
    private const RELACIONES = [
        'cliente:id,nombre,tipo_documento,numero_documento',
        'detalles.equipos:id,codigo,nombre',
        'detalles.categoria:id,nombre',
        'reservas:id,solicitud_alquiler_id,codigo,estado',
        'creador:id,nombre',
        'responsableDecision:id,nombre',
    ];

    public function __construct(private readonly ServicioVinculacionClienteSolicitud $clientes) {}

    public function __invoke(VincularClienteSolicitud $solicitud, SolicitudAlquiler $solicitudAlquiler): SolicitudAlquilerRecurso
    {
        $vinculada = $this->clientes->vincular($solicitudAlquiler, $solicitud->validated(), $solicitud->user());

        return new SolicitudAlquilerRecurso($vinculada->load(self::RELACIONES));
    }
}
