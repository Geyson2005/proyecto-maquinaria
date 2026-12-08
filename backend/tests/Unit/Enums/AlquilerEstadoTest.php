<?php

namespace Tests\Unit\Enums;

use App\Enums\EstadoAlquiler;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(EstadoAlquiler::class)]
class AlquilerEstadoTest extends TestCase
{
    private const PERMITIDAS = [
        'pendiente_entrega' => ['activo', 'cancelado'],
        'activo' => ['finalizado'],
        'finalizado' => [],
        'cancelado' => [],
    ];

    public function test_define_los_cuatro_estados_almacenados(): void
    {
        $this->assertSame(['pendiente_entrega', 'activo', 'finalizado', 'cancelado'], EstadoAlquiler::valores());
    }

    #[DataProvider('etiquetas')]
    public function test_ca137_cada_estado_tiene_su_etiqueta_en_espanol(EstadoAlquiler $estado, string $etiqueta): void
    {
        $this->assertSame($etiqueta, $estado->etiqueta());
    }

    public static function etiquetas(): array
    {
        return [
            'pendiente de entrega' => [EstadoAlquiler::PendienteEntrega, 'Pendiente de entrega'],
            'activo' => [EstadoAlquiler::Activo, 'Activo'],
            'finalizado' => [EstadoAlquiler::Finalizado, 'Finalizado'],
            'cancelado' => [EstadoAlquiler::Cancelado, 'Cancelado'],
        ];
    }

    #[DataProvider('transiciones')]
    public function test_ca129_la_matriz_de_transiciones(EstadoAlquiler $origen, EstadoAlquiler $destino, bool $esperado): void
    {
        $this->assertSame($esperado, $origen->puedeCambiarA($destino));
    }

    public static function transiciones(): array
    {
        $casos = [];

        foreach (EstadoAlquiler::cases() as $origen) {
            foreach (EstadoAlquiler::cases() as $destino) {
                $casos["{$origen->value} → {$destino->value}"] = [
                    $origen,
                    $destino,
                    in_array($destino->value, self::PERMITIDAS[$origen->value], true),
                ];
            }
        }

        return $casos;
    }

    #[DataProvider('operaciones')]
    public function test_ca130_ca133_ca145_operaciones_que_admite_cada_estado(
        EstadoAlquiler $estado,
        bool $esFinal,
        bool $seCancela,
        bool $admiteEntregas,
        bool $admiteDevoluciones,
    ): void {
        $this->assertSame($esFinal, $estado->esFinal());
        $this->assertSame($seCancela, $estado->puedeCancelarse());
        $this->assertSame($admiteEntregas, $estado->aceptaEntregas());
        $this->assertSame($admiteDevoluciones, $estado->aceptaDevoluciones());
    }

    public static function operaciones(): array
    {
        return [
            'pendiente de entrega' => [EstadoAlquiler::PendienteEntrega, false, true, true, false],
            'activo' => [EstadoAlquiler::Activo, false, false, false, true],
            'finalizado' => [EstadoAlquiler::Finalizado, true, false, false, false],
            'cancelado' => [EstadoAlquiler::Cancelado, true, false, false, false],
        ];
    }
}
