<?php

namespace App\Enums;

// Controla el avance individual del equipo desde la entrega pendiente hasta su devolución.
enum EstadoDetalleAlquiler: string
{
    case PendienteEntrega = 'pendiente_entrega';
    case Entregado = 'entregado';
    case Devuelto = 'devuelto';

    public function etiqueta(): string
    {
        return match ($this) {
            self::PendienteEntrega => 'Pendiente de entrega',
            self::Entregado => 'Entregado',
            self::Devuelto => 'Devuelto',
        };
    }

    public function puedeEntregarse(): bool
    {
        return $this === self::PendienteEntrega;
    }

    public function puedeDevolverse(): bool
    {
        return $this === self::Entregado;
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
