<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\PanelSolicitud;
use App\Services\Dashboard\ServicioPanel;
use Illuminate\Http\JsonResponse;

class PanelController extends Controller
{
    public function __construct(private readonly ServicioPanel $panel) {}

    public function __invoke(PanelSolicitud $solicitud): JsonResponse
    {
        return response()->json([
            'data' => $this->panel->construir($solicitud->user(), $solicitud->input('desde'), $solicitud->input('hasta')),
        ]);
    }
}