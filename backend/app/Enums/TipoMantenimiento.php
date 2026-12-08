<?php

namespace App\Enums;

enum TipoMantenimiento: string
{
    case Preventivo = 'preventivo';
    case Correctivo = 'correctivo';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Preventivo => 'Preventivo',
            self::Correctivo => 'Correctivo',
        };
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
