<?php

namespace App\Enums;

// Estado de cobranza de un alquiler. No se guarda: se calcula siempre a partir del monto total
// y de los pagos vigentes (en centavos, para no arrastrar errores de redondeo).
enum EstadoCobranza: string
{
    case SinPagos = 'sin_pagos';
    case Parcial = 'parcial';
    case Pagado = 'pagado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::SinPagos => 'Sin pagos',
            self::Parcial => 'Pago parcial',
            self::Pagado => 'Pagado',
        };
    }

    // Un alquiler sin importe que cobrar (total cero) se considera pagado.
    public static function resolver(int $totalCentimos, int $pagadoCentimos): self
    {
        if ($pagadoCentimos >= $totalCentimos) {
            return self::Pagado;
        }

        return $pagadoCentimos <= 0 ? self::SinPagos : self::Parcial;
    }

    // El saldo nunca es negativo.
    public static function saldo(int $totalCentimos, int $pagadoCentimos): int
    {
        return max(0, $totalCentimos - $pagadoCentimos);
    }
}
