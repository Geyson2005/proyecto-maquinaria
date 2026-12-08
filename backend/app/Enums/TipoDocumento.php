<?php

namespace App\Enums;

// Define los documentos admitidos para identificar al cliente.
enum TipoDocumento: string
{
    case Dni = 'dni';
    case Ruc = 'ruc';
    case Ce = 'ce';
    case Pasaporte = 'pasaporte';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Dni => 'DNI',
            self::Ruc => 'RUC',
            self::Ce => 'Carné de extranjería',
            self::Pasaporte => 'Pasaporte',
        };
    }
}
