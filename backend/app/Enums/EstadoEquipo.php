<?php

namespace App\Enums;

// Define los estados del equipo y las transiciones permitidas entre ellos.
enum EstadoEquipo: string
{
    case Disponible = 'disponible';
    case Alquilado = 'alquilado';
    case Mantenimiento = 'mantenimiento';
    case Danado = 'danado';
    case Inactivo = 'inactivo';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Disponible => 'Disponible',
            self::Alquilado => 'Alquilado',
            self::Mantenimiento => 'Mantenimiento',
            self::Danado => 'Dañado',
            self::Inactivo => 'Inactivo',
        };
    }

    public function transicionesPermitidas(): array
    {
        return match ($this) {
            self::Disponible => [self::Alquilado, self::Mantenimiento, self::Inactivo],
            self::Alquilado => [self::Disponible, self::Danado, self::Mantenimiento],
            self::Mantenimiento => [self::Disponible, self::Inactivo],
            self::Danado => [self::Mantenimiento, self::Inactivo],
            self::Inactivo => [self::Disponible],
        };
    }

    public function transicionesManuales(): array
    {
        return match ($this) {
            self::Disponible => [self::Mantenimiento, self::Inactivo],
            self::Mantenimiento => [self::Disponible, self::Inactivo],
            self::Danado => [self::Inactivo],
            self::Inactivo => [self::Disponible],
            self::Alquilado => [],
        };
    }

    public function puedeCambiarA(self $destino): bool
    {
        return in_array($destino, $this->transicionesPermitidas(), true);
    }

    public function puedeCambiarManualmenteA(self $destino): bool
    {
        return in_array($destino, $this->transicionesManuales(), true);
    }

    public function requiereMotivoAlIngresar(): bool
    {
        return in_array($this, [self::Mantenimiento, self::Inactivo], true);
    }

    public function bloqueaAlquiler(): bool
    {
        return in_array($this, [self::Mantenimiento, self::Danado, self::Inactivo], true);
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
