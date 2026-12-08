<?php

namespace App\Enums;

// Define cuándo un alquiler puede recibir entregas, devoluciones o una cancelación.
enum EstadoAlquiler: string
{
    case PendienteEntrega = 'pendiente_entrega';
    case Activo = 'activo';
    case Finalizado = 'finalizado';
    case Cancelado = 'cancelado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::PendienteEntrega => 'Pendiente de entrega',
            self::Activo => 'Activo',
            self::Finalizado => 'Finalizado',
            self::Cancelado => 'Cancelado',
        };
    }

    public function transicionesPermitidas(): array
    {
        return match ($this) {
            self::PendienteEntrega => [self::Activo, self::Cancelado],
            self::Activo => [self::Finalizado],
            self::Finalizado, self::Cancelado => [],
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

    public function puedeCancelarse(): bool
    {
        return $this === self::PendienteEntrega;
    }

    public function aceptaEntregas(): bool
    {
        return $this === self::PendienteEntrega;
    }

    public function aceptaDevoluciones(): bool
    {
        return $this === self::Activo;
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
