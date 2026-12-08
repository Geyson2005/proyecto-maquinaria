<?php

namespace App\Exceptions;

class ExcepcionReglaPago extends ExcepcionReglaNegocio
{
    public static function superaSaldo(string $saldo): static
    {
        return new static(
            "El pago supera el saldo pendiente del alquiler ({$saldo}).",
            422,
            'PAGO_SUPERA_SALDO',
            [],
            ['saldo' => $saldo],
        );
    }

    public static function alquilerNoAdmitePago(string $estado): static
    {
        return new static("No se pueden registrar pagos en un alquiler cancelado (estado actual: {$estado}).", 422, 'ALQUILER_NO_ADMITE_PAGO');
    }

    public static function pagoYaAnulado(): static
    {
        return new static('El pago ya fue anulado.', 422, 'PAGO_YA_ANULADO');
    }

    public static function alquilerTienePagos(): static
    {
        return new static('El alquiler tiene pagos vigentes. Anúlelos antes de cancelarlo.', 409, 'ALQUILER_CON_PAGOS');
    }
}