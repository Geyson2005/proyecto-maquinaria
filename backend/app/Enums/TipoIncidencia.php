<?php

namespace App\Enums;

// Distingue los tipos de problemas que se pueden reportar en un equipo.
enum TipoIncidencia: string
{
    case Dano = 'dano';
    case PiezaFaltante = 'pieza_faltante';
    case FallaFuncionamiento = 'falla_funcionamiento';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Dano => 'Daño',
            self::PiezaFaltante => 'Faltante',
            self::FallaFuncionamiento => 'Falla de funcionamiento',
            self::Otro => 'Otro',
        };
    }
}
