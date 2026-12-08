<?php

namespace App\Enums;

enum EstadoMantenimiento: string
{
    case Programado = 'programado';
    case EnCurso = 'en_curso';
    case Completado = 'completado';
    case Cancelado = 'cancelado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Programado => 'Programado',
            self::EnCurso => 'En curso',
            self::Completado => 'Completado',
            self::Cancelado => 'Cancelado',
        };
    }

    public function transicionesPermitidas(): array
    {
        return match ($this) {
            self::Programado => [self::EnCurso, self::Cancelado],
            self::EnCurso => [self::Completado],
            self::Completado, self::Cancelado => [],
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

    public function puedeIniciarse(): bool
    {
        return $this === self::Programado;
    }

    public function puedeCompletarse(): bool
    {
        return $this === self::EnCurso;
    }

    // Solo un mantenimiento programado se cancela; uno en curso se completa.
    public function puedeCancelarse(): bool
    {
        return $this === self::Programado;
    }

    // Un mantenimiento programado o en curso mantiene bloqueado el periodo del equipo.
    public function bloqueaDisponibilidad(): bool
    {
        return in_array($this, [self::Programado, self::EnCurso], true);
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
