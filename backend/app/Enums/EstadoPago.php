<?php

namespace App\Enums;

enum EstadoPago: string
{
    case Vigente = 'vigente';
    case Anulado = 'anulado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Vigente => 'Vigente',
            self::Anulado => 'Anulado',
        };
    }

    // Solo un pago vigente cuenta para el total pagado y el saldo.
    public function cuentaParaSaldo(): bool
    {
        return $this === self::Vigente;
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
