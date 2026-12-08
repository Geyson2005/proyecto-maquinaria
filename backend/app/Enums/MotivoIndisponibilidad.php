<?php

namespace App\Enums;

// Reúne los motivos por los que un equipo no puede asignarse a un alquiler.
enum MotivoIndisponibilidad: string
{
    case Reservado = 'RESERVADO';
    case Alquilado = 'ALQUILADO';
    case Mantenimiento = 'MANTENIMIENTO';
    case Danado = 'DANADO';
    case Inactivo = 'INACTIVO';
    case IncidenciaAbierta = 'INCIDENCIA_ABIERTA';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Reservado => 'Reservado',
            self::Alquilado => 'Alquilado',
            self::Mantenimiento => 'En mantenimiento',
            self::Danado => 'Dañado',
            self::Inactivo => 'Inactivo',
            self::IncidenciaAbierta => 'Incidencia abierta',
        };
    }
}
