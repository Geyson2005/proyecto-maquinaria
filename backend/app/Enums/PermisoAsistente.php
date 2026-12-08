<?php

namespace App\Enums;

enum PermisoAsistente: string
{
    case ConsultarDisponibilidad = 'asistente:disponibilidad';
    case RegistrarSolicitudes = 'asistente:solicitudes';

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
