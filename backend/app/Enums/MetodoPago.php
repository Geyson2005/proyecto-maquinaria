<?php

namespace App\Enums;

enum MetodoPago: string
{
    case Efectivo = 'efectivo';
    case Transferencia = 'transferencia';
    case Deposito = 'deposito';
    case Tarjeta = 'tarjeta';
    case BilleteraDigital = 'billetera_digital';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Efectivo => 'Efectivo',
            self::Transferencia => 'Transferencia',
            self::Deposito => 'Depósito',
            self::Tarjeta => 'Tarjeta',
            self::BilleteraDigital => 'Yape/Plin',
            self::Otro => 'Otro',
        };
    }

    // La transferencia y el depósito exigen indicar la referencia de la operación.
    public function requiereReferencia(): bool
    {
        return in_array($this, [self::Transferencia, self::Deposito], true);
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
