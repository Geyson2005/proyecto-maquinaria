<?php

namespace App\Services\Equipment;

use App\Models\ArchivoEquipo;
use App\Models\Equipo;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

// Guarda los archivos del equipo y retira el archivo físico si falla el registro en la base de datos.
class ServicioArchivoEquipo
{
    public function __construct(private readonly ServicioAuditoria $auditoria) {}

    public function store(Equipo $equipos, UploadedFile $archivo, Usuario $actor): ArchivoEquipo
    {
        $disco = (string) config('maquinaria.archivos.disk');
        $mime = (string) $archivo->getMimeType();

        $ruta = $archivo->store("equipos/{$equipos->id}", $disco);

        if ($ruta === false) {
            throw new RuntimeException('No se pudo guardar el archivo.');
        }

        try {
            return DB::transaction(function () use ($equipos, $archivo, $actor, $ruta, $mime): ArchivoEquipo {
                $registro = ArchivoEquipo::create([
                    'equipo_id' => $equipos->id,
                    'clase' => str_starts_with($mime, 'image/') ? 'foto' : 'documento',
                    'ruta' => $ruta,
                    'nombre_original' => Str::limit($archivo->getClientOriginalName(), 255, ''),
                    'mime' => $mime,
                    'tamano' => (int) $archivo->getSize(),
                    'subido_por' => $actor->id,
                ]);

                $this->auditoria->registrar(
                    'archivo_equipo.subido',
                    $registro,
                    null,
                    ['equipo_id' => $equipos->id, 'nombre_original' => $registro->nombre_original, 'clase' => $registro->clase],
                    $actor,
                );

                return $registro;
            });
        } catch (Throwable $e) {
            // La transacción no revierte archivos físicos: retiro el archivo si el registro falla.
            Storage::disk($disco)->delete($ruta);

            throw $e;
        }
    }
}
