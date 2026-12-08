<?php

namespace App\Enums;

// Relaciona el resultado de la devolución con el estado del equipo y la necesidad de reportar daños.
enum ResultadoDevolucion: string
{
    case Bueno = 'bueno';
    case RequiereMantenimiento = 'requiere_mantenimiento';
    case Danado = 'danado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Bueno => 'Buen estado',
            self::RequiereMantenimiento => 'Requiere mantenimiento',
            self::Danado => 'Dañado',
        };
    }

    public function estadoDestino(): EstadoEquipo
    {
        return match ($this) {
            self::Bueno => EstadoEquipo::Disponible,
            self::RequiereMantenimiento => EstadoEquipo::Mantenimiento,
            self::Danado => EstadoEquipo::Danado,
        };
    }

    public function requiereReporteDano(): bool
    {
        return $this === self::Danado;
    }

    public function creaIncidencia(): bool
    {
        return $this === self::Danado;
    }
}
