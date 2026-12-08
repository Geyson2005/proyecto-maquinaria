<?php

namespace App\Enums;

// Identifica el canal desde el que se registró la solicitud.
enum OrigenSolicitud: string
{
    case Interno = 'interno';
    case Asistente = 'asistente';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Interno => 'Interno',
            self::Asistente => 'Asistente',
        };
    }
}
