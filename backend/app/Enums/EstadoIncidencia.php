<?php

namespace App\Enums;

// Define las etapas de atención de una incidencia.
enum EstadoIncidencia: string
{
    case Abierta = 'abierta';
    case EnRevision = 'en_revision';
    case Resuelta = 'resuelta';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Abierta => 'Abierta',
            self::EnRevision => 'En revisión',
            self::Resuelta => 'Resuelta',
        };
    }

    public function bloqueaDisponibilidad(): bool
    {
        return $this !== self::Resuelta;
    }

    public function transicionesPermitidas(): array
    {
        return match ($this) {
            self::Abierta => [self::EnRevision, self::Resuelta],
            self::EnRevision => [self::Resuelta],
            self::Resuelta => [],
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

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
