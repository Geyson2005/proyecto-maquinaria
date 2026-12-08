<?php

namespace App\Enums;

// Tipos de movimiento del historial de un equipo.
// Identifica el tipo de movimiento guardado en el historial del equipo.
enum TipoEventoHistorial: string
{
    case CambioEstado = 'cambio_estado';
    case Reserva = 'reserva';
    case Alquiler = 'alquiler';
    case Devolucion = 'devolucion';
    case Mantenimiento = 'mantenimiento';

    public function etiqueta(): string
    {
        return match ($this) {
            self::CambioEstado => 'Cambio de estado',
            self::Reserva => 'Reserva',
            self::Alquiler => 'Alquiler',
            self::Devolucion => 'Devolución',
            self::Mantenimiento => 'Mantenimiento',
        };
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
