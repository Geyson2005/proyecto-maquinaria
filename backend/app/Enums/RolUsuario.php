<?php

namespace App\Enums;

// Define los roles disponibles y permite identificar a los usuarios internos.
enum RolUsuario: string
{
    case Administrador = 'administrador';
    case EncargadoAlquileres = 'encargado_alquileres';
    case TecnicoMantenimiento = 'tecnico_mantenimiento';
    case Asistente = 'asistente';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Administrador => 'Administrador',
            self::EncargadoAlquileres => 'Encargado de alquileres',
            self::TecnicoMantenimiento => 'Técnico de mantenimiento',
            self::Asistente => 'Asistente (cuenta técnica)',
        };
    }

    public static function interno(): array
    {
        return [self::Administrador, self::EncargadoAlquileres, self::TecnicoMantenimiento];
    }

    public static function valoresInternos(): array
    {
        return array_map(fn (self $rol): string => $rol->value, self::interno());
    }
}
