<?php

namespace App\Services\Payments;

use App\Enums\EstadoCobranza;
use App\Enums\MetodoPago;
use App\Enums\EstadoPago;
use App\Enums\EstadoAlquiler;
use App\Exceptions\ExcepcionReglaPago;
use App\Models\Pago;
use App\Models\Alquiler;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Availability\ServicioDisponibilidad;
use App\Services\Support\GeneradorCodigos;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServicioPago
{
    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioDisponibilidad $disponibilidad,
        private readonly GeneradorCodigos $codigos,
    ) {}

    public function registrar(Alquiler $alquiler, array $datos, Usuario $actor): Pago
    {
        return DB::transaction(function () use ($alquiler, $datos, $actor): Pago {
            $bloqueado = Alquiler::query()->whereKey($alquiler->getKey())->lockForUpdate()->firstOrFail();

            if ($bloqueado->estado === EstadoAlquiler::Cancelado) {
                throw ExcepcionReglaPago::alquilerNoAdmitePago($bloqueado->estado->etiqueta());
            }

            $metodo = MetodoPago::tryFrom((string) ($datos['metodo'] ?? ''));

            if ($metodo === null) {
                throw ValidationException::withMessages(['metodo' => ['Seleccione el medio de pago.']]);
            }

            $referencia = $this->vacioANulo($datos['referencia'] ?? null);

            if ($metodo->requiereReferencia() && $referencia === null) {
                throw ValidationException::withMessages(['referencia' => ['La referencia es obligatoria para transferencias y depósitos.']]);
            }

            $fechaPago = (string) $datos['fecha_pago'];

            if ($fechaPago > $this->disponibilidad->hoy()) {
                throw ValidationException::withMessages(['fecha_pago' => ['La fecha del pago no puede ser futura.']]);
            }

            $centimos = $this->aCentimos($datos['monto']);

            if ($centimos <= 0) {
                throw ValidationException::withMessages(['monto' => ['El importe debe ser mayor que cero.']]);
            }

            $saldo = EstadoCobranza::saldo($this->aCentimos($bloqueado->monto_total), $this->centimosPagados($bloqueado->id));

            if ($centimos > $saldo) {
                throw ExcepcionReglaPago::superaSaldo($this->formatearMonto($saldo));
            }

            $pago = new Pago;
            $pago->fill([
                'monto' => $this->formatearMonto($centimos),
                'metodo' => $metodo->value,
                'fecha_pago' => $fechaPago,
                'referencia' => $referencia,
                'notas' => $this->vacioANulo($datos['notas'] ?? null),
            ]);
            $pago->forceFill([
                'codigo' => $this->codigos->codigoPago(),
                'alquiler_id' => $bloqueado->id,
                'estado' => EstadoPago::Vigente->value,
                'creado_por' => $actor->id,
            ])->save();

            $this->auditoria->registrar('pago.registrado', $pago, null, [
                'codigo' => $pago->codigo,
                'alquiler_id' => $bloqueado->id,
                'monto' => $this->formatearMonto($centimos),
                'metodo' => $metodo->value,
                'fecha_pago' => $fechaPago,
                'referencia' => $referencia,
            ], $actor);

            return $pago;
        });
    }

    public function anular(Pago $pago, string $motivo, Usuario $actor): Pago
    {
        $motivo = trim($motivo);

        if ($motivo === '') {
            throw ValidationException::withMessages(['motivo' => ['Debe indicar el motivo de la anulación.']]);
        }

        return DB::transaction(function () use ($pago, $motivo, $actor): Pago {
            $bloqueado = Pago::query()->whereKey($pago->getKey())->lockForUpdate()->firstOrFail();

            if ($bloqueado->estado !== EstadoPago::Vigente) {
                throw ExcepcionReglaPago::pagoYaAnulado();
            }

            $bloqueado->forceFill([
                'estado' => EstadoPago::Anulado->value,
                'anulado_en' => now(),
                'anulado_por' => $actor->id,
                'motivo_anulacion' => $motivo,
            ])->save();

            $this->auditoria->registrar(
                'pago.anulado',
                $bloqueado,
                ['estado' => 'vigente', 'monto' => $bloqueado->monto],
                ['estado' => 'anulado', 'motivo' => $motivo],
                $actor,
            );

            return $bloqueado;
        });
    }

    public function resumen(Alquiler $alquiler): array
    {
        $total = $this->aCentimos($alquiler->monto_total);
        $pagado = $this->centimosPagados($alquiler->id);
        $estado = EstadoCobranza::resolver($total, $pagado);

        return [
            'monto_total' => $this->formatearMonto($total),
            'total_pagado' => $this->formatearMonto($pagado),
            'saldo' => $this->formatearMonto(EstadoCobranza::saldo($total, $pagado)),
            'estado_cobranza' => $estado->value,
            'etiqueta_cobranza' => $estado->etiqueta(),
        ];
    }

    private function centimosPagados(int $alquilerId): int
    {
        return $this->aCentimos(Pago::query()->where('alquiler_id', $alquilerId)->where('estado', EstadoPago::Vigente->value)->sum('monto'));
    }

    private function aCentimos(mixed $valor): int
    {
        return (int) round(((float) $valor) * 100);
    }

    private function formatearMonto(int $centimos): string
    {
        return number_format($centimos / 100, 2, '.', '');
    }

    private function vacioANulo(mixed $valor): ?string
    {
        $valor = is_string($valor) ? trim($valor) : $valor;

        return $valor === null || $valor === '' ? null : (string) $valor;
    }
}