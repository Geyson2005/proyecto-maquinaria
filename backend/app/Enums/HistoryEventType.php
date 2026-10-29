<?php

namespace App\Enums;

// Tipos de movimiento del historial de un equipo. 
enum HistoryEventType: string
{
    case StatusChange = 'status_change';
    case Reservation = 'reservation';
    case Rental = 'rental';
    case Return = 'return';
    case Maintenance = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::StatusChange => 'Cambio de estado',
            self::Reservation => 'Reserva',
            self::Rental => 'Alquiler',
            self::Return => 'Devolución',
            self::Maintenance => 'Mantenimiento',
        };
    }

    
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}