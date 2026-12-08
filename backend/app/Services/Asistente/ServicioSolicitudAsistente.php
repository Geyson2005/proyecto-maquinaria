<?php

namespace App\Services\Asistente;

use App\Enums\OrigenSolicitud;
use App\Exceptions\ExcepcionReglaAsistente;
use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\SolicitudAlquiler;
use App\Models\Usuario;
use App\Services\RentalRequests\ServicioSolicitudAlquiler;
use Illuminate\Support\Facades\DB;

class ServicioSolicitudAsistente
{
    public function __construct(private readonly ServicioSolicitudAlquiler $solicitudes) {}

    public function registrar(array $datos, Usuario $asistente, string $claveIdempotencia): array
    {
        $detalles = $this->normalizarDetalles((array) $datos['detalles']);
        $huella = $this->calcularHuella($datos, $detalles);

        try {
            return DB::transaction(function () use ($datos, $detalles, $asistente, $claveIdempotencia, $huella): array {
                // Serializa las comprobaciones de reenvío incluso cuando dos peticiones llegan a la vez.
                DB::selectOne('SELECT pg_advisory_xact_lock(1, hashtext(?))', [$claveIdempotencia]);
                DB::selectOne('SELECT pg_advisory_xact_lock(2, hashtext(?))', [$huella]);

                $porClave = SolicitudAlquiler::query()->where('clave_idempotencia', $claveIdempotencia)->first();

                if ($porClave !== null) {
                    // La misma clave solo vale para el mismo contenido.
                    if ($porClave->origen !== OrigenSolicitud::Asistente || $porClave->huella_solicitud !== $huella) {
                        throw ExcepcionReglaAsistente::claveReutilizada();
                    }

                    return $this->resultado($porClave, true);
                }

                // Defensa adicional: el mismo pedido reenviado con otra clave en las últimas horas.
                $reciente = SolicitudAlquiler::query()
                    ->where('origen', OrigenSolicitud::Asistente->value)
                    ->where('estado', 'pendiente')
                    ->where('huella_solicitud', $huella)
                    ->where('created_at', '>=', now()->subHours(max(1, (int) config('asistente.horas_duplicados'))))
                    ->orderBy('id')
                    ->first();

                if ($reciente !== null) {
                    return $this->resultado($reciente, true);
                }

                $creada = $this->solicitudes->crear($this->datosSolicitud($datos, $detalles), $asistente, OrigenSolicitud::Asistente, $claveIdempotencia);

                if ($creada->huella_solicitud === null) {
                    $creada->forceFill(['huella_solicitud' => $huella])->save();
                }

                return $this->resultado($creada, false);
            });
        } catch (ExcepcionReglaNegocio $e) {
            $respuesta = $e->render()->getData(true);

            if (($respuesta['codigo'] ?? null) === 'EQUIPO_NO_DISPONIBLE') {
                throw ExcepcionReglaAsistente::sinDisponibilidad($this->detallesIndisponibles((array) ($respuesta['indisponible'] ?? [])));
            }

            throw $e;
        }
    }

    private function normalizarDetalles(array $detalles): array
    {
        return collect($detalles)->map(fn (array $detalle) => ! empty($detalle['equipo_id'])
            ? ['equipo_id' => (int) $detalle['equipo_id']]
            : ['categoria_id' => (int) $detalle['categoria_id'], 'cantidad' => (int) ($detalle['cantidad'] ?? 1)])->values()->all();
    }

    private function calcularHuella(array $datos, array $detalles): string
    {
        $prospecto = (array) $datos['prospecto'];
        $lineas = collect($detalles)->map(fn (array $detalle) => isset($detalle['equipo_id'])
            ? 'e:'.$detalle['equipo_id']
            : 'c:'.$detalle['categoria_id'].':'.$detalle['cantidad'])->sort()->values()->all();

        return hash('sha256', json_encode([
            strtoupper(trim((string) $prospecto['documento'])),
            (string) $datos['inicio'],
            (string) $datos['fin'],
            $lineas,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    private function datosSolicitud(array $datos, array $detalles): array
    {
        $prospecto = (array) $datos['prospecto'];
        $email = isset($prospecto['email']) ? trim((string) $prospecto['email']) : '';
        $notas = isset($datos['notas']) ? trim((string) $datos['notas']) : '';

        return [
            'cliente_id' => null,
            'prospecto_nombre' => trim((string) $prospecto['nombre']),
            'prospecto_documento' => strtoupper(trim((string) $prospecto['documento'])),
            'prospecto_telefono' => trim((string) $prospecto['telefono']),
            'prospecto_email' => $email === '' ? null : strtolower($email),
            'inicio_solicitado' => (string) $datos['inicio'],
            'fin_solicitado' => (string) $datos['fin'],
            'notas' => $notas === '' ? null : $notas,
            'detalles' => $detalles,
        ];
    }

    private function detallesIndisponibles(array $indisponible): array
    {
        return collect($indisponible)->map(fn (array $detalle) => isset($detalle['categoria_id'])
            ? ['tipo' => 'categoria', 'nombre' => $detalle['nombre'], 'solicitado' => $detalle['solicitado'], 'disponible' => $detalle['disponible']]
            : ['tipo' => 'equipos', 'codigo' => $detalle['codigo'], 'nombre' => $detalle['nombre']])->values()->all();
    }

    private function resultado(SolicitudAlquiler $solicitud, bool $duplicado): array
    {
        $solicitud->load(['detalles.equipos:id,codigo,nombre', 'detalles.categoria:id,nombre']);

        return [
            'solicitud' => $solicitud,
            'duplicado' => $duplicado,
            'datos' => [
                'codigo' => $solicitud->codigo,
                'estado' => $solicitud->estado->value,
                'etiqueta_estado' => $solicitud->estado->etiqueta(),
                'inicio' => $solicitud->inicio_solicitado->toDateString(),
                'fin' => $solicitud->fin_solicitado->toDateString(),
                'detalles' => $solicitud->detalles->map(fn ($detalle) => [
                    'nombre' => $detalle->equipos?->nombre ?? $detalle->categoria?->nombre,
                    'cantidad' => $detalle->cantidad ?? 1,
                ])->values()->all(),
            ],
        ];
    }
}
