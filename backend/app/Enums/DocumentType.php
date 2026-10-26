<?php

namespace App\Enums;

enum DocumentType: string
{
    case Dni = 'dni';
    case Ruc = 'ruc';
    case Ce = 'ce';
    case Passport = 'passport';

    public function label(): string
    {
        return match ($this) {
            self::Dni => 'DNI',
            self::Ruc => 'RUC',
            self::Ce => 'Carné de extranjería',
            self::Passport => 'Pasaporte',
        };
    }
}
