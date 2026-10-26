<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case RentalManager = 'rental_manager';
    case MaintenanceTechnician = 'maintenance_technician';
    case Assistant = 'assistant';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::RentalManager => 'Encargado de alquileres',
            self::MaintenanceTechnician => 'Técnico de mantenimiento',
            self::Assistant => 'Asistente (cuenta técnica)',
        };
    }

    /**
     * Roles que pueden iniciar sesión en la interfaz.
     *
     * @return array<int, self>
     */
    public static function internal(): array
    {
        return [self::Admin, self::RentalManager, self::MaintenanceTechnician];
    }

    /**
     * @return array<int, string>
     */
    public static function internalValues(): array
    {
        return array_map(fn (self $role): string => $role->value, self::internal());
    }
}
