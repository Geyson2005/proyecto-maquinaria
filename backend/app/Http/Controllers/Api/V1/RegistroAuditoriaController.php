<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Audit\ListarRegistrosAuditoriaSolicitud;
use App\Http\Resources\RegistroAuditoriaRecurso;
use App\Models\RegistroAuditoria;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

// Permite consultar la auditoría con filtros para ubicar quién realizó cada operación.
class RegistroAuditoriaController extends Controller
{
    public function index(ListarRegistrosAuditoriaSolicitud $solicitud): AnonymousResourceCollection
    {
        $registros = RegistroAuditoria::query()
            ->with('usuario:id,nombre')
            ->when($solicitud->filled('usuario_id'), fn ($consulta) => $consulta->where('usuario_id', $solicitud->integer('usuario_id')))
            ->when($solicitud->filled('accion'), fn ($consulta) => $consulta->where('accion', $solicitud->input('accion')))
            ->when($solicitud->filled('tipo_entidad'), fn ($consulta) => $consulta->where('tipo_entidad', $solicitud->input('tipo_entidad')))
            ->when($solicitud->filled('entidad_id'), fn ($consulta) => $consulta->where('entidad_id', $solicitud->integer('entidad_id')))
            ->when($solicitud->filled('desde'), fn ($consulta) => $consulta->where('created_at', '>=', Carbon::parse($solicitud->input('desde'))->startOfDay()))
            ->when($solicitud->filled('hasta'), fn ($consulta) => $consulta->where('created_at', '<=', Carbon::parse($solicitud->input('hasta'))->endOfDay()))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($solicitud->porPagina())
            ->withQueryString();

        return RegistroAuditoriaRecurso::collection($registros);
    }
}
