<?php

namespace App\Enums;

// Unifica las condiciones físicas que se registran al entregar o recibir un equipo.
enum CondicionEquipo: string
{
    case Bueno = 'bueno';
    case Regular = 'regular';
    case Malo = 'malo';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Bueno => 'Buena',
            self::Regular => 'Regular',
            self::Malo => 'Deficiente',
        };
    }
}
