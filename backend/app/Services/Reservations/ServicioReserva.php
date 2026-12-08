<?php

namespace App\Services\Reservations;

use App\Enums\EstadoReserva;
use App\Enums\EstadoSolicitud;
use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\BloqueoDisponibilidad;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\Reserva;
use App\Models\SolicitudAlquiler;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Availability\ServicioDisponibilidad;
use App\Services\Support\GeneradorCodigos;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Aparta los equipos para un periodo y libera sus bloqueos al cancelar o vencer la reserva.
class ServicioReserva
{
    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioDisponibilidad $disponibilidad,
        private readonly GeneradorCodigos $generadorCodigos,
    ) {}

    public function crearDesdeSolicitud(SolicitudAlquiler $solicitud, array $equipoIds, ?string $venceEn, Usuario $actor): Reserva
    {
        return DB::transaction(function () use ($solicitud, $equipoIds, $venceEn, $actor): Reserva {
            // Bloqueo la solicitud mientras se convierte para impedir que se reserve dos veces.
            $bloqueado = SolicitudAlquiler::query()->whereKey($solicitud->getKey())->lockForUpdate()->firstOrFail();

            if ($bloqueado->estado !== EstadoSolicitud::Aprobada) {
                throw ExcepcionReglaNegocio::solicitudNoAprobada();
            }

            $yaReservada = Reserva::query()
                ->where('solicitud_alquiler_id', $bloqueado->id)
                ->whereIn('estado', ['activo', 'convertida'])
                ->exists();

            if ($yaReservada) {
                throw ExcepcionReglaNegocio::solicitudYaReservada();
            }

            if ($bloqueado->cliente_id === null) {
                throw ValidationException::withMessages([
                    'cliente_id' => ['La solicitud no tiene un cliente registrado. Vincule o cree el cliente primero.'],
                ]);
            }

            return $this->reservar(
                $bloqueado->cliente_id,
                $bloqueado->inicio_solicitado->toDateString(),
                $bloqueado->fin_solicitado->toDateString(),
                $this->resolverEquipos($bloqueado, $equipoIds),
                $bloqueado->id,
                $venceEn,
                $actor,
            );
        });
    }

    public function crearDirecto(array $datos, Usuario $actor): Reserva
    {
        return DB::transaction(fn (): Reserva => $this->reservar(
            (int) $datos['cliente_id'],
            $datos['fecha_inicio'],
            $datos['fecha_fin'],
            array_map('intval', (array) ($datos['ids_equipos'] ?? [])),
            null,
            $datos['vence_en'] ?? null,
            $actor,
        ));
    }

    public function cancelar(Reserva $reserva, string $motivo, Usuario $actor): Reserva
    {
        $motivo = trim($motivo);

        if ($motivo === '') {
            throw ValidationException::withMessages(['motivo' => ['Debe indicar el motivo de la cancelación.']]);
        }

        return DB::transaction(function () use ($reserva, $motivo, $actor): Reserva {
            $bloqueado = Reserva::query()->whereKey($reserva->getKey())->lockForUpdate()->firstOrFail();

            if (! $bloqueado->estado->puedeCancelarse()) {
                throw ExcepcionReglaNegocio::reservaNoCancelable($bloqueado->estado->etiqueta());
            }

            $bloqueado->forceFill([
                'estado' => EstadoReserva::Cancelado->value,
                'cancelado_en' => now(),
                'cancelado_por' => $actor->id,
                'motivo_cancelacion' => $motivo,
                'actualizado_por' => $actor->id,
            ])->save();

            $this->liberarBloqueos($bloqueado, 'Reserva cancelada: '.$motivo);

            $this->auditoria->registrar(
                'reserva.cancelada',
                $bloqueado,
                ['estado' => 'activo'],
                ['estado' => 'cancelado', 'motivo' => $motivo],
                $actor,
            );

            return $bloqueado;
        });
    }

    // Vence las reservas activas cuya fecha de vencimiento ya pasó y libera su disponibilidad.
    // Las reservas convertidas en alquiler no se modifican.

    public function vencerReservas(?Carbon $ahora = null): int
    {
        $ahora ??= now();

        $ids = Reserva::query()
            ->where('estado', EstadoReserva::Activo->value)
            ->whereNotNull('vence_en')
            ->where('vence_en', '<=', $ahora)
            ->pluck('id');

        $vencida = 0;

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, &$vencida): void {
                $bloqueado = Reserva::query()->whereKey($id)->lockForUpdate()->first();

                if ($bloqueado === null || $bloqueado->estado !== EstadoReserva::Activo) {
                    return;
                }

                $bloqueado->forceFill(['estado' => EstadoReserva::Vencida->value])->save();
                $this->liberarBloqueos($bloqueado, 'Reserva vencida');
                $this->auditoria->registrar('reserva.vencida', $bloqueado, ['estado' => 'activo'], ['estado' => 'vencida']);

                $vencida++;
            });
        }

        return $vencida;
    }

    private function resolverEquipos(SolicitudAlquiler $solicitud, array $proporcionados): array
    {
        $detalles = $solicitud->detalles()->get();

        $concretos = $detalles->whereNotNull('equipo_id')->pluck('equipo_id')->map(fn ($id) => (int) $id)->all();
        $extras = array_values(array_diff(array_values(array_unique(array_map('intval', $proporcionados))), $concretos));

        $asignados = [];

        foreach ($detalles->whereNotNull('categoria_id') as $detalle) {
            $paraCategoria = Equipo::query()
                ->whereIn('id', $extras)
                ->where('categoria_id', $detalle->categoria_id)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (count($paraCategoria) !== $detalle->cantidad) {
                throw ValidationException::withMessages([
                    'ids_equipos' => ["Seleccione exactamente {$detalle->cantidad} equipo(s) de la categoría solicitada."],
                ]);
            }

            $asignados = array_merge($asignados, $paraCategoria);
        }

        if (count($extras) !== count($asignados)) {
            throw ValidationException::withMessages([
                'ids_equipos' => ['Algunos equipos seleccionados no corresponden a la solicitud.'],
            ]);
        }

        return array_merge($concretos, $asignados);
    }

    private function reservar(int $clienteId, string $inicio, string $fin, array $equipoIds, ?int $solicitudId, ?string $venceEn, Usuario $actor): Reserva
    {
        $cliente = Cliente::query()->find($clienteId);

        if ($cliente === null || ! $cliente->esta_activo) {
            throw ValidationException::withMessages(['cliente_id' => ['El cliente seleccionado no está disponible o está desactivado.']]);
        }

        if ($inicio < $this->disponibilidad->hoy()) {
            throw ValidationException::withMessages(['fecha_inicio' => ['La fecha inicial no puede ser anterior a hoy.']]);
        }

        if ($fin < $inicio) {
            throw ValidationException::withMessages(['fecha_fin' => ['La fecha final no puede ser anterior a la inicial.']]);
        }

        $ids = array_values(array_unique($equipoIds));
        sort($ids);

        if ($ids === []) {
            throw ValidationException::withMessages(['ids_equipos' => ['Seleccione al menos un equipo.']]);
        }

        // Bloquea las filas de los equipos en orden de id (evita interbloqueos entre reservas simultáneas).
        $equipos = Equipo::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();

        if ($equipos->count() !== count($ids)) {
            throw ValidationException::withMessages(['ids_equipos' => ['Alguno de los equipos seleccionados no existe.']]);
        }

        $indisponible = [];

        foreach ($equipos as $detalle) {
            $motivos = $this->disponibilidad->motivosPara($detalle, $inicio, $fin);

            if ($motivos !== []) {
                $indisponible[] = [
                    'equipo_id' => $detalle->id,
                    'codigo' => $detalle->codigo,
                    'nombre' => $detalle->nombre,
                    'motivos' => $motivos,
                ];
            }
        }

        if ($indisponible !== []) {
            throw ExcepcionReglaNegocio::equipoIndisponible($indisponible);
        }

        $reserva = new Reserva;
        $reserva->fill([
            'cliente_id' => $clienteId,
            'fecha_inicio' => $inicio,
            'fecha_fin' => $fin,
            'vence_en' => $venceEn,
        ]);
        $reserva->forceFill([
            'codigo' => $this->generadorCodigos->codigoReserva(),
            'solicitud_alquiler_id' => $solicitudId,
            'estado' => EstadoReserva::Activo->value,
            'creado_por' => $actor->id,
        ])->save();

        foreach ($equipos as $detalle) {
            $detalleReserva = $reserva->detalles()->create(['equipo_id' => $detalle->id]);

            $this->disponibilidad->crearBloqueo($detalle, $inicio, $fin, 'detalle_reserva_id', $detalleReserva->id);
        }

        $this->auditoria->registrar('reserva.creada', $reserva, null, [
            'codigo' => $reserva->codigo,
            'cliente_id' => $clienteId,
            'solicitud_alquiler_id' => $solicitudId,
            'fecha_inicio' => $inicio,
            'fecha_fin' => $fin,
            'ids_equipos' => $ids,
        ], $actor);

        return $reserva;
    }

    private function liberarBloqueos(Reserva $reserva, string $motivo): void
    {
        BloqueoDisponibilidad::query()
            ->activo()
            ->whereIn('detalle_reserva_id', $reserva->detalles()->pluck('id'))
            ->update(['liberado_en' => now(), 'motivo_liberacion' => Str::limit($motivo, 250, '')]);
    }
}
