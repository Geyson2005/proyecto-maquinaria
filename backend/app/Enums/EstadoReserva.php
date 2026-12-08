<?php

namespace App\Enums;

// Define las etapas de la reserva y las condiciones para cancelarla.
enum EstadoReserva: string
{
    case Activo = 'activo';
    case Cancelado = 'cancelado';
    case Convertida = 'convertida';
    case Vencida = 'vencida';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Activo => 'Activa',
            self::Cancelado => 'Cancelada',
            self::Convertida => 'Convertida',
            self::Vencida => 'Vencida',
        };
    }

    public function puedeCancelarse(): bool
    {
        return $this === self::Activo;
    }

    public function mantieneDisponibilidad(): bool
    {
        return $this === self::Activo;
    }

    public function ocupaSolicitud(): bool
    {
        return in_array($this, [self::Activo, self::Convertida], true);
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
