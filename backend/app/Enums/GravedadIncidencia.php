<?php

namespace App\Enums;

// Unifica los niveles de gravedad que puede tener una incidencia.
enum GravedadIncidencia: string
{
    case Baja = 'baja';
    case Media = 'media';
    case Alta = 'alta';
    case Critica = 'critica';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Baja => 'Leve',
            self::Media => 'Media',
            self::Alta => 'Alta',
            self::Critica => 'Crítica',
        };
    }
}
