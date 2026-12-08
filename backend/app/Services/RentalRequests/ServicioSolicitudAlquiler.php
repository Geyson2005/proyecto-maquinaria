<?php

namespace App\Services\RentalRequests;

use App\Enums\EstadoSolicitud;
use App\Enums\OrigenSolicitud;
use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\CategoriaEquipo;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\Reserva;
use App\Models\SolicitudAlquiler;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Availability\ServicioDisponibilidad;
use App\Services\Support\GeneradorCodigos;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Ciclo de vida de las solicitudes de alquiler: registro, modificación, aprobación,
// rechazo y cancelación. Registrar una solicitud valida la disponibilidad pero no bloquea el periodo.

// Gestiona la solicitud y revisa sus equipos y fechas antes de aprobarla, rechazarla o cancelarla.
class ServicioSolicitudAlquiler
{
    private const CAMPOS_AUDITADOS = ['codigo', 'cliente_id', 'inicio_solicitado', 'fin_solicitado', 'estado', 'origen', 'notas'];

    private const FILLABLE = [
        'cliente_id', 'prospecto_nombre', 'prospecto_documento', 'prospecto_telefono', 'prospecto_email',
        'inicio_solicitado', 'fin_solicitado', 'notas',
    ];

    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioDisponibilidad $disponibilidad,
        private readonly GeneradorCodigos $generadorCodigos,
    ) {}

    public function crear(array $datos, Usuario $actor, OrigenSolicitud $origen = OrigenSolicitud::Interno, ?string $claveIdempotencia = null): SolicitudAlquiler
    {
        if ($claveIdempotencia !== null) {
            $existente = SolicitudAlquiler::query()->where('clave_idempotencia', $claveIdempotencia)->first();

            if ($existente !== null) {
                return $existente;
            }
        }

        $this->validarSolicitud($datos);
        $this->validarDetallesDisponibles($datos['detalles'], $datos['inicio_solicitado'], $datos['fin_solicitado']);

        try {
            return DB::transaction(function () use ($datos, $actor, $origen, $claveIdempotencia): SolicitudAlquiler {
                $solicitud = new SolicitudAlquiler;
                $solicitud->fill(Arr::only($datos, self::FILLABLE));
                $solicitud->forceFill([
                    'codigo' => $this->generadorCodigos->codigoSolicitud(),
                    'estado' => EstadoSolicitud::Pendiente->value,
                    'origen' => $origen->value,
                    'clave_idempotencia' => $claveIdempotencia,
                    'creado_por' => $actor->id,
                ])->save();

                $this->sincronizarDetalles($solicitud, $datos['detalles']);

                $this->auditoria->registrar('solicitud_alquiler.creada', $solicitud, null, $this->instantanea($solicitud), $actor);

                return $solicitud;
            });
        } catch (UniqueConstraintViolationException $e) {
            // Dos envíos simultáneos con la misma clave de idempotencia: gana el primero.
            if ($claveIdempotencia !== null) {
                $existente = SolicitudAlquiler::query()->where('clave_idempotencia', $claveIdempotencia)->first();

                if ($existente !== null) {
                    return $existente;
                }
            }

            throw $e;
        }
    }

    // Solo una solicitud pendiente puede modificarse. Una vez aprobada, rechazada o cancelada no se puede cambiar.

    public function actualizar(SolicitudAlquiler $solicitud, array $datos, Usuario $actor): SolicitudAlquiler
    {
        $this->validarSolicitud($datos);

        return DB::transaction(function () use ($solicitud, $datos, $actor): SolicitudAlquiler {
            $bloqueado = $this->bloquear($solicitud);

            if (! $bloqueado->estado->esEditable()) {
                throw ExcepcionReglaNegocio::solicitudNoEditable();
            }

            $this->validarDetallesDisponibles($datos['detalles'], $datos['inicio_solicitado'], $datos['fin_solicitado']);

            $bloqueado->fill(Arr::only($datos, self::FILLABLE));

            [$anterior, $nuevo] = $this->auditoria->cambios($bloqueado);

            $anteriorDetalles = $this->resumenDetalles($bloqueado);
            $this->sincronizarDetalles($bloqueado, $datos['detalles']);
            $nuevoDetalles = $this->resumenDetalles($bloqueado);

            if ($anteriorDetalles !== $nuevoDetalles) {
                $anterior['detalles'] = $anteriorDetalles;
                $nuevo['detalles'] = $nuevoDetalles;
            }

            if ($nuevo !== []) {
                $bloqueado->forceFill(['actualizado_por' => $actor->id])->save();
                $this->auditoria->registrar('solicitud_alquiler.actualizada', $bloqueado, $anterior, $nuevo, $actor);
            }

            return $bloqueado;
        });
    }

    public function aprobar(SolicitudAlquiler $solicitud, Usuario $actor): SolicitudAlquiler
    {
        return DB::transaction(function () use ($solicitud, $actor): SolicitudAlquiler {
            $bloqueado = $this->bloquear($solicitud);
            $previo = $bloqueado->estado->value;

            $this->validarTransicion($bloqueado, EstadoSolicitud::Aprobada);

            // Vuelve a comprobar que sigue habiendo disponibilidad antes de aprobar.
            $this->validarDetallesDisponibles(
                $this->datosDetalles($bloqueado),
                $bloqueado->inicio_solicitado->toDateString(),
                $bloqueado->fin_solicitado->toDateString(),
            );

            $bloqueado->forceFill([
                'estado' => EstadoSolicitud::Aprobada->value,
                'decidido_por' => $actor->id,
                'decidido_en' => now(),
                'actualizado_por' => $actor->id,
            ])->save();

            $this->auditoria->registrar('solicitud_alquiler.aprobada', $bloqueado, ['estado' => $previo], ['estado' => 'aprobada'], $actor);

            return $bloqueado;
        });
    }

    public function rechazar(SolicitudAlquiler $solicitud, string $motivo, Usuario $actor): SolicitudAlquiler
    {
        $motivo = trim($motivo);

        if ($motivo === '') {
            throw ValidationException::withMessages(['motivo' => ['Debe indicar el motivo del rechazo.']]);
        }

        return DB::transaction(function () use ($solicitud, $motivo, $actor): SolicitudAlquiler {
            $bloqueado = $this->bloquear($solicitud);
            $previo = $bloqueado->estado->value;

            $this->validarTransicion($bloqueado, EstadoSolicitud::Rechazada);

            $bloqueado->forceFill([
                'estado' => EstadoSolicitud::Rechazada->value,
                'motivo_decision' => $motivo,
                'decidido_por' => $actor->id,
                'decidido_en' => now(),
                'actualizado_por' => $actor->id,
            ])->save();

            $this->auditoria->registrar('solicitud_alquiler.rechazada', $bloqueado, ['estado' => $previo], ['estado' => 'rechazada', 'motivo' => $motivo], $actor);

            return $bloqueado;
        });
    }

    // Una solicitud aprobada con una reserva vigente no se cancela: primero se cancela la reserva.

    public function cancelar(SolicitudAlquiler $solicitud, ?string $motivo, Usuario $actor): SolicitudAlquiler
    {
        return DB::transaction(function () use ($solicitud, $motivo, $actor): SolicitudAlquiler {
            $bloqueado = $this->bloquear($solicitud);
            $previo = $bloqueado->estado->value;

            $this->validarTransicion($bloqueado, EstadoSolicitud::Cancelado);

            $tieneReserva = Reserva::query()
                ->where('solicitud_alquiler_id', $bloqueado->id)
                ->whereIn('estado', ['activo', 'convertida'])
                ->exists();

            if ($tieneReserva) {
                throw ExcepcionReglaNegocio::solicitudTieneReservaActiva();
            }

            $motivo = $motivo === null ? null : trim($motivo);
            $motivo = $motivo === '' ? null : $motivo;

            $bloqueado->forceFill([
                'estado' => EstadoSolicitud::Cancelado->value,
                'motivo_decision' => $motivo,
                'actualizado_por' => $actor->id,
            ])->save();

            $this->auditoria->registrar('solicitud_alquiler.cancelada', $bloqueado, ['estado' => $previo], ['estado' => 'cancelado', 'motivo' => $motivo], $actor);

            return $bloqueado;
        });
    }

    private function bloquear(SolicitudAlquiler $solicitud): SolicitudAlquiler
    {
        return SolicitudAlquiler::query()->whereKey($solicitud->getKey())->lockForUpdate()->firstOrFail();
    }

    private function validarTransicion(SolicitudAlquiler $solicitud, EstadoSolicitud $destino): void
    {
        if (! $solicitud->estado->puedeCambiarA($destino)) {
            throw ExcepcionReglaNegocio::transicionSolicitudInvalida($solicitud->estado->etiqueta(), $destino->etiqueta());
        }
    }

    private function validarSolicitud(array $datos): void
    {
        $clienteId = $datos['cliente_id'] ?? null;

        if ($clienteId === null) {
            if (blank($datos['prospecto_nombre'] ?? null)) {
                throw ValidationException::withMessages(['cliente_id' => ['Indique el cliente de la solicitud.']]);
            }
        } else {
            $cliente = Cliente::query()->find((int) $clienteId);

            if ($cliente === null) {
                throw ValidationException::withMessages(['cliente_id' => ['El cliente seleccionado no existe.']]);
            }

            if (! $cliente->esta_activo) {
                throw ValidationException::withMessages(['cliente_id' => ['El cliente seleccionado está desactivado.']]);
            }
        }

        if ($datos['inicio_solicitado'] < $this->disponibilidad->hoy()) {
            throw ValidationException::withMessages(['inicio_solicitado' => ['La fecha inicial no puede ser anterior a hoy.']]);
        }
    }

    // Comprueba cada ítem: un equipo concreto debe estar disponible en el periodo; una categoría
    // debe tener al menos la cantidad pedida de equipos disponibles.

    private function validarDetallesDisponibles(array $detalles, string $inicio, string $fin): void
    {
        $idsConcretos = collect($detalles)
            ->pluck('equipo_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();

        $indisponible = [];

        foreach ($detalles as $detalle) {
            if (! empty($detalle['equipo_id'])) {
                $equipos = Equipo::query()->find((int) $detalle['equipo_id']);

                if ($equipos === null) {
                    throw ValidationException::withMessages(['detalles' => ['Alguno de los equipos solicitados no existe.']]);
                }

                $motivos = $this->disponibilidad->motivosPara($equipos, $inicio, $fin);

                if ($motivos !== []) {
                    $indisponible[] = [
                        'equipo_id' => $equipos->id,
                        'codigo' => $equipos->codigo,
                        'nombre' => $equipos->nombre,
                        'motivos' => $motivos,
                    ];
                }

                continue;
            }

            $categoria = CategoriaEquipo::query()->find((int) ($detalle['categoria_id'] ?? 0));

            if ($categoria === null || ! $categoria->esta_activo) {
                throw ValidationException::withMessages(['detalles' => ['Alguna de las categorías solicitadas no está activa.']]);
            }

            $cantidad = (int) ($detalle['cantidad'] ?? 1);
            $disponible = $this->disponiblesEnCategoria($categoria->id, $inicio, $fin, $idsConcretos);

            if ($disponible < $cantidad) {
                $indisponible[] = [
                    'categoria_id' => $categoria->id,
                    'nombre' => $categoria->nombre,
                    'solicitado' => $cantidad,
                    'disponible' => $disponible,
                    'motivos' => [[
                        'codigo' => 'INSUFFICIENT_STOCK',
                        'etiqueta' => 'Equipos disponibles insuficientes',
                        'desde' => null,
                        'hasta' => null,
                    ]],
                ];
            }
        }

        if ($indisponible !== []) {
            throw ExcepcionReglaNegocio::equipoIndisponible($indisponible);
        }
    }

    private function disponiblesEnCategoria(int $categoriaId, string $inicio, string $fin, array $idsExcluidos): int
    {
        $filas = $this->disponibilidad
            ->consultar($inicio, $fin, ['categoria_id' => $categoriaId, 'disponibilidad' => 'disponible'], 500)
            ->items();

        return collect($filas)
            ->reject(fn (array $fila) => in_array($fila['equipos']['id'], $idsExcluidos, true))
            ->count();
    }

    private function sincronizarDetalles(SolicitudAlquiler $solicitud, array $detalles): void
    {
        $solicitud->detalles()->delete();

        foreach ($detalles as $detalle) {
            if (! empty($detalle['equipo_id'])) {
                $solicitud->detalles()->create(['equipo_id' => (int) $detalle['equipo_id']]);
            } else {
                $solicitud->detalles()->create([
                    'categoria_id' => (int) $detalle['categoria_id'],
                    'cantidad' => (int) ($detalle['cantidad'] ?? 1),
                ]);
            }
        }
    }

    private function datosDetalles(SolicitudAlquiler $solicitud): array
    {
        return $solicitud->detalles()->orderBy('id')->get()
            ->map(fn ($detalle) => [
                'equipo_id' => $detalle->equipo_id,
                'categoria_id' => $detalle->categoria_id,
                'cantidad' => $detalle->cantidad,
            ])
            ->all();
    }

    // Resumen ordenado de los ítems, para comparar y auditar cambios.

    private function resumenDetalles(SolicitudAlquiler $solicitud): array
    {
        $filas = $solicitud->detalles()->get()
            ->map(fn ($detalle) => $detalle->equipo_id !== null
                ? ['equipo_id' => $detalle->equipo_id]
                : ['categoria_id' => $detalle->categoria_id, 'cantidad' => $detalle->cantidad])
            ->all();

        usort($filas, fn (array $a, array $b) => strcmp((string) json_encode($a), (string) json_encode($b)));

        return $filas;
    }

    private function instantanea(SolicitudAlquiler $solicitud): array
    {
        return $this->auditoria->instantanea($solicitud, self::CAMPOS_AUDITADOS) + ['detalles' => $this->resumenDetalles($solicitud)];
    }
}
