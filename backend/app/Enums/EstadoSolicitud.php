<?php

namespace App\Enums;

// Define las etapas de revisión de una solicitud de alquiler.
enum EstadoSolicitud: string
{
    case Pendiente = 'pendiente';
    case Aprobada = 'aprobada';
    case Rechazada = 'rechazada';
    case Cancelado = 'cancelado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Aprobada => 'Aprobada',
            self::Rechazada => 'Rechazada',
            self::Cancelado => 'Cancelada',
        };
    }

    public function transicionesPermitidas(): array
    {
        return match ($this) {
            self::Pendiente => [self::Aprobada, self::Rechazada, self::Cancelado],
            self::Aprobada => [self::Cancelado],
            self::Rechazada, self::Cancelado => [],
        };
    }

    public function puedeCambiarA(self $destino): bool
    {
        return in_array($destino, $this->transicionesPermitidas(), true);
    }

    public function esFinal(): bool
    {
        return $this->transicionesPermitidas() === [];
    }

    public function esEditable(): bool
    {
        return $this === self::Pendiente;
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
