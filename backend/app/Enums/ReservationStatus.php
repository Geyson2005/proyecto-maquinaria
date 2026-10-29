<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Active = 'active';
    case Cancelled = 'cancelled';
    case Converted = 'converted';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Activa',
            self::Cancelled => 'Cancelada',
            self::Converted => 'Convertida',
            self::Expired => 'Vencida',
        };
    }

    /**
     * Solo una reserva activa puede cancelarse.
     */
    public function canBeCancelled(): bool
    {
        return $this === self::Active;
    }

    /**
     * Solo una reserva activa mantiene bloqueado el periodo de los equipos.
     * Al convertirse en alquiler, su bloqueo pasa al alquiler (Sprint 4).
     */
    public function holdsAvailability(): bool
    {
        return $this === self::Active;
    }

    /**
     * Estados que cuentan como «reserva vigente» de una solicitud (máximo una por solicitud).
     */
    public function occupiesRequest(): bool
    {
        return in_array($this, [self::Active, self::Converted], true);
    }

    
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}