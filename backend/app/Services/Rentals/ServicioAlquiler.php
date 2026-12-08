<?php

namespace App\Services\Rentals;

use App\Enums\EstadoPago;
use App\Enums\EstadoDetalleAlquiler;
use App\Enums\EstadoAlquiler;
use App\Enums\EstadoReserva;
use App\Exceptions\ExcepcionReglaNegocio;
use App\Exceptions\ExcepcionReglaPago;
use App\Models\BloqueoDisponibilidad;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\Pago;
use App\Models\Alquiler;
use App\Models\Reserva;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Availability\ServicioDisponibilidad;
use App\Services\Support\GeneradorCodigos;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ServicioAlquiler
{
    private const CAMPOS_AUDITADOS = [
        'codigo', 'reserva_id', 'solicitud_alquiler_id', 'cliente_id', 'fecha_inicio',
        'fecha_devolucion_prevista', 'estado', 'monto_total', 'origen_monto',
    ];

    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioDisponibilidad $disponibilidad,
        private readonly GeneradorCodigos $codigos,
    ) {}

    public function crearDesdeReserva(Reserva $reserva, ?string $montoTotal, Usuario $actor): Alquiler
    {
        return DB::transaction(function () use ($reserva, $montoTotal, $actor): Alquiler {
            $bloqueado = Reserva::query()->whereKey($reserva->getKey())->lockForUpdate()->firstOrFail();

            if ($bloqueado->estado !== EstadoReserva::Activo) {
                throw ExcepcionReglaNegocio::reservaNoActiva($bloqueado->estado->etiqueta());
            }

            $yaAlquilada = Alquiler::query()
                ->where('reserva_id', $bloqueado->id)
                ->where('estado', '<>', EstadoAlquiler::Cancelado->value)
                ->exists();

            if ($yaAlquilada) {
                throw ExcepcionReglaNegocio::reservaYaAlquilada();
            }

            $this->validarClienteActivo($bloqueado->cliente_id);

            $detallesReserva = $bloqueado->detalles()->orderBy('id')->get();
            $equipos = Equipo::query()
                ->whereIn('id', $detallesReserva->pluck('equipo_id')->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $inicio = $bloqueado->fecha_inicio->toDateString();
            $fin = $bloqueado->fecha_fin->toDateString();

            // Los bloqueos de la propia reserva no cuentan como conflicto: solo el estado del equipo.
            $this->validarDisponibilidad($equipos, $inicio, $fin, ignorarBloqueos: true);

            $alquiler = $this->guardar($bloqueado->cliente_id, $inicio, $fin, $equipos, $montoTotal, $actor, $bloqueado->id, $bloqueado->solicitud_alquiler_id);

            $porId = $equipos->keyBy('id');

            foreach ($detallesReserva as $detalleReserva) {
                $detalle = $porId->get($detalleReserva->equipo_id);
                $detalleAlquiler = $alquiler->detalles()->create(['equipo_id' => $detalle->id]);

                $moved = BloqueoDisponibilidad::query()
                    ->activo()
                    ->where('detalle_reserva_id', $detalleReserva->id)
                    ->update(['detalle_reserva_id' => null, 'detalle_alquiler_id' => $detalleAlquiler->id]);

                if ($moved === 0) {
                    $this->disponibilidad->crearBloqueo($detalle, $inicio, $fin, 'detalle_alquiler_id', $detalleAlquiler->id);
                }
            }

            $bloqueado->forceFill(['estado' => EstadoReserva::Convertida->value, 'actualizado_por' => $actor->id])->save();

            $this->auditoria->registrar('alquiler.creado', $alquiler, null, $this->instantanea($alquiler, $equipos), $actor);
            $this->auditoria->registrar(
                'reserva.convertida',
                $bloqueado,
                ['estado' => 'activo'],
                ['estado' => 'convertida', 'codigo_alquiler' => $alquiler->codigo],
                $actor,
            );

            return $alquiler;
        });
    }

    public function crearDirecto(array $datos, Usuario $actor): Alquiler
    {
        return DB::transaction(function () use ($datos, $actor): Alquiler {
            $clienteId = (int) $datos['cliente_id'];
            $inicio = (string) $datos['fecha_inicio'];
            $fin = (string) $datos['fecha_devolucion_prevista'];

            $this->validarClienteActivo($clienteId);

            if ($inicio < $this->disponibilidad->hoy()) {
                throw ValidationException::withMessages(['fecha_inicio' => ['La fecha de inicio no puede ser anterior a hoy.']]);
            }

            if ($fin < $inicio) {
                throw ValidationException::withMessages([
                    'fecha_devolucion_prevista' => ['La fecha prevista de devolución no puede ser anterior al inicio.'],
                ]);
            }

            $ids = array_values(array_unique(array_map('intval', (array) ($datos['ids_equipos'] ?? []))));
            sort($ids);

            if ($ids === []) {
                throw ValidationException::withMessages(['ids_equipos' => ['Seleccione al menos un equipo.']]);
            }

            $equipos = Equipo::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();

            if ($equipos->count() !== count($ids)) {
                throw ValidationException::withMessages(['ids_equipos' => ['Alguno de los equipos seleccionados no existe.']]);
            }

            $this->validarDisponibilidad($equipos, $inicio, $fin, ignorarBloqueos: false);

            $manual = isset($datos['monto_total']) && $datos['monto_total'] !== '' ? (string) $datos['monto_total'] : null;
            $alquiler = $this->guardar($clienteId, $inicio, $fin, $equipos, $manual, $actor, null, null);

            foreach ($equipos as $detalle) {
                $detalleAlquiler = $alquiler->detalles()->create(['equipo_id' => $detalle->id]);

                $this->disponibilidad->crearBloqueo($detalle, $inicio, $fin, 'detalle_alquiler_id', $detalleAlquiler->id);
            }

            $this->auditoria->registrar('alquiler.creado', $alquiler, null, $this->instantanea($alquiler, $equipos), $actor);

            return $alquiler;
        });
    }

    public function cancelar(Alquiler $alquiler, string $motivo, Usuario $actor): Alquiler
    {
        $motivo = trim($motivo);

        if ($motivo === '') {
            throw ValidationException::withMessages(['motivo' => ['Debe indicar el motivo de la cancelación.']]);
        }

        return DB::transaction(function () use ($alquiler, $motivo, $actor): Alquiler {
            $bloqueado = Alquiler::query()->whereKey($alquiler->getKey())->lockForUpdate()->firstOrFail();

            if (! $bloqueado->estado->puedeCancelarse()) {
                throw ExcepcionReglaNegocio::alquilerNoCancelable($bloqueado->estado->etiqueta());
            }

            $detalles = $bloqueado->detalles()->get();

            if ($detalles->contains(fn ($detalle) => $detalle->estado !== EstadoDetalleAlquiler::PendienteEntrega)) {
                throw ExcepcionReglaNegocio::alquilerTieneEntregas();
            }

            $tienePagos = Pago::query()
                ->where('alquiler_id', $bloqueado->id)
                ->where('estado', EstadoPago::Vigente->value)
                ->exists();

            if ($tienePagos) {
                throw ExcepcionReglaPago::alquilerTienePagos();
            }

            $bloqueado->forceFill([
                'estado' => EstadoAlquiler::Cancelado->value,
                'cancelado_en' => now(),
                'cancelado_por' => $actor->id,
                'motivo_cancelacion' => $motivo,
                'actualizado_por' => $actor->id,
            ])->save();

            BloqueoDisponibilidad::query()
                ->activo()
                ->whereIn('detalle_alquiler_id', $detalles->pluck('id')->all())
                ->update(['liberado_en' => now(), 'motivo_liberacion' => Str::limit('Alquiler cancelado: '.$motivo, 250, '')]);

            $this->auditoria->registrar(
                'alquiler.cancelado',
                $bloqueado,
                ['estado' => 'pendiente_entrega'],
                ['estado' => 'cancelado', 'motivo' => $motivo],
                $actor,
            );

            return $bloqueado;
        });
    }

    private function validarClienteActivo(int $clienteId): void
    {
        $cliente = Cliente::query()->find($clienteId);

        if ($cliente === null) {
            throw ValidationException::withMessages(['cliente_id' => ['El cliente seleccionado no existe.']]);
        }

        if (! $cliente->esta_activo) {
            throw ValidationException::withMessages(['cliente_id' => ['El cliente seleccionado está desactivado.']]);
        }
    }

    private function validarDisponibilidad(Collection $equipos, string $inicio, string $fin, bool $ignorarBloqueos): void
    {
        $indisponibles = [];

        foreach ($equipos as $detalle) {
            $motivos = $ignorarBloqueos
                ? $this->disponibilidad->motivosEstadoPara($detalle, $inicio, $fin)
                : $this->disponibilidad->motivosPara($detalle, $inicio, $fin);

            if ($motivos !== []) {
                $indisponibles[] = [
                    'equipo_id' => $detalle->id,
                    'codigo' => $detalle->codigo,
                    'nombre' => $detalle->nombre,
                    'motivos' => $motivos,
                ];
            }
        }

        if ($indisponibles !== []) {
            throw ExcepcionReglaNegocio::equipoIndisponible($indisponibles);
        }
    }

    private function guardar(
        int $clienteId,
        string $inicio,
        string $fin,
        Collection $equipos,
        ?string $montoTotal,
        Usuario $actor,
        ?int $reservaId,
        ?int $solicitudId,
    ): Alquiler {
        $monto = $this->resolverMonto($equipos, $inicio, $fin, $montoTotal);

        $alquiler = new Alquiler;
        $alquiler->fill([
            'cliente_id' => $clienteId,
            'fecha_inicio' => $inicio,
            'fecha_devolucion_prevista' => $fin,
            'monto_total' => $monto['valor'],
        ]);
        $alquiler->forceFill([
            'codigo' => $this->codigos->codigoAlquiler(),
            'reserva_id' => $reservaId,
            'solicitud_alquiler_id' => $solicitudId,
            'estado' => EstadoAlquiler::PendienteEntrega->value,
            'origen_monto' => $monto['origen'],
            'creado_por' => $actor->id,
        ])->save();

        return $alquiler;
    }

    private function resolverMonto(Collection $equipos, string $inicio, string $fin, ?string $manual): array
    {
        if ($manual !== null && $manual !== '') {
            if ((float) $manual < 0) {
                throw ValidationException::withMessages(['monto_total' => ['El monto total no puede ser negativo.']]);
            }

            return ['valor' => number_format((float) $manual, 2, '.', ''), 'origen' => Alquiler::MONTO_MANUAL];
        }

        $dias = (int) Carbon::parse($inicio)->diffInDays(Carbon::parse($fin), true) + 1;
        $centimos = 0;

        foreach ($equipos as $detalle) {
            if ($detalle->tarifa_diaria === null) {
                throw ValidationException::withMessages([
                    'monto_total' => ['Indique el monto total: hay equipos sin tarifa diaria.'],
                ]);
            }

            $centimos += (int) round(((float) $detalle->tarifa_diaria) * 100) * $dias;
        }

        return ['valor' => number_format($centimos / 100, 2, '.', ''), 'origen' => Alquiler::MONTO_CALCULADO];
    }

    private function instantanea(Alquiler $alquiler, Collection $equipos): array
    {
        return $this->auditoria->instantanea($alquiler, self::CAMPOS_AUDITADOS) + ['ids_equipos' => $equipos->pluck('id')->sort()->values()->all()];
    }
}