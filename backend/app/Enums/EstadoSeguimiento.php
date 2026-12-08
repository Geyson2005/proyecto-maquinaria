<?php

namespace App\Enums;

use DateTimeImmutable;

// Calcula la situación del alquiler a partir de su estado y de la fecha prevista de devolución.
enum EstadoSeguimiento: string
{
    case Pendiente = 'pendiente';
    case Activo = 'activo';
    case ProximoVencer = 'proximo_vencer';
    case Atrasado = 'atrasado';
    case Finalizado = 'finalizado';
    case Cancelado = 'cancelado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Activo => 'Activo',
            self::ProximoVencer => 'Próximo a vencer',
            self::Atrasado => 'Vencido',
            self::Finalizado => 'Finalizado',
            self::Cancelado => 'Cancelado',
        };
    }

    public static function resolver(EstadoAlquiler $estado, string $previstaDevolucion, string $hoy, int $diasProximoVencimiento = 2): self
    {
        return match ($estado) {
            EstadoAlquiler::PendienteEntrega => self::Pendiente,
            EstadoAlquiler::Finalizado => self::Finalizado,
            EstadoAlquiler::Cancelado => self::Cancelado,
            EstadoAlquiler::Activo => self::paraActivos($previstaDevolucion, $hoy, $diasProximoVencimiento),
        };
    }

    public static function diasAtraso(string $previstaDevolucion, string $hoy): int
    {
        if ($previstaDevolucion >= $hoy) {
            return 0;
        }

        return (new DateTimeImmutable($previstaDevolucion))->diff(new DateTimeImmutable($hoy))->days;
    }

    private static function paraActivos(string $previstaDevolucion, string $hoy, int $diasProximoVencimiento): self
    {
        if ($previstaDevolucion < $hoy) {
            return self::Atrasado;
        }

        $limite = (new DateTimeImmutable($hoy))->modify("+{$diasProximoVencimiento} days")->format('Y-m-d');

        return $previstaDevolucion <= $limite ? self::ProximoVencer : self::Activo;
    }
}
