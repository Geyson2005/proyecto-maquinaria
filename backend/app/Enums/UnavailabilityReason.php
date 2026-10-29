<?php

namespace App\Enums;

enum UnavailabilityReason: string
{
    case Reserved = 'RESERVED';
    case Rented = 'RENTED';
    case Maintenance = 'MAINTENANCE';
    case Damaged = 'DAMAGED';
    case Inactive = 'INACTIVE';

    public function label(): string
    {
        return match ($this) {
            self::Reserved => 'Reservado',
            self::Rented => 'Alquilado',
            self::Maintenance => 'En mantenimiento',
            self::Damaged => 'Dañado',
            self::Inactive => 'Inactivo',
        };
    }
}