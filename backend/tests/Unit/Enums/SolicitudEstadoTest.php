<?php

namespace Tests\Unit\Enums;

use App\Enums\EstadoSolicitud;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(EstadoSolicitud::class)]
class SolicitudEstadoTest extends TestCase
{
    private const PERMITIDAS = [
        'pendiente' => ['aprobada', 'rechazada', 'cancelado'],
        'aprobada' => ['cancelado'],
        'rechazada' => [],
        'cancelado' => [],
    ];

    public function test_define_los_cuatro_estados_de_una_solicitud(): void
    {
        $this->assertSame(['pendiente', 'aprobada', 'rechazada', 'cancelado'], EstadoSolicitud::valores());
    }

    #[DataProvider('etiquetas')]
    public function test_ca099_cada_estado_tiene_su_etiqueta_en_espanol(EstadoSolicitud $estado, string $etiqueta): void
    {
        $this->assertSame($etiqueta, $estado->etiqueta());
    }

    public static function etiquetas(): array
    {
        return [
            'pendiente' => [EstadoSolicitud::Pendiente, 'Pendiente'],
            'aprobada' => [EstadoSolicitud::Aprobada, 'Aprobada'],
            'rechazada' => [EstadoSolicitud::Rechazada, 'Rechazada'],
            'cancelada' => [EstadoSolicitud::Cancelado, 'Cancelada'],
        ];
    }

    #[DataProvider('transiciones')]
    public function test_ca098_la_matriz_de_transiciones(EstadoSolicitud $origen, EstadoSolicitud $destino, bool $esperado): void
    {
        $this->assertSame($esperado, $origen->puedeCambiarA($destino));
    }

    public static function transiciones(): array
    {
        $casos = [];

        foreach (EstadoSolicitud::cases() as $origen) {
            foreach (EstadoSolicitud::cases() as $destino) {
                $casos["{$origen->value} → {$destino->value}"] = [
                    $origen,
                    $destino,
                    in_array($destino->value, self::PERMITIDAS[$origen->value], true),
                ];
            }
        }

        return $casos;
    }
}
