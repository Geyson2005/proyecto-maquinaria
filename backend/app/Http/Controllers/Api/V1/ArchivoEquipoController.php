<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Equipment\SubirArchivoEquipoSolicitud;
use App\Http\Resources\ArchivoEquipoRecurso;
use App\Models\ArchivoEquipo;
use App\Models\Equipo;
use App\Services\Equipment\ServicioArchivoEquipo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Recibe los archivos del equipo y delega su almacenamiento al servicio correspondiente.
class ArchivoEquipoController extends Controller
{
    public function __construct(private readonly ServicioArchivoEquipo $archivos) {}

    public function index(Equipo $equipos): AnonymousResourceCollection
    {
        Gate::authorize('verArchivos', $equipos);

        return ArchivoEquipoRecurso::collection($equipos->archivos()->orderByDesc('id')->get());
    }

    public function store(SubirArchivoEquipoSolicitud $solicitud, Equipo $equipos): JsonResponse
    {
        $registro = $this->archivos->store($equipos, $solicitud->file('file'), $solicitud->user());

        return (new ArchivoEquipoRecurso($registro))->response()->setStatusCode(201);
    }

    public function download(Equipo $equipos, ArchivoEquipo $archivo): StreamedResponse
    {
        Gate::authorize('verArchivos', $equipos);

        abort_unless($archivo->equipo_id === $equipos->id, 404);

        $disco = Storage::disk((string) config('maquinaria.archivos.disk'));

        abort_unless($disco->exists($archivo->ruta), 404);

        return $disco->download($archivo->ruta, $archivo->nombre_original);
    }
}
