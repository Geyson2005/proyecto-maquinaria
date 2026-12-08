<?php

namespace Tests\Unit\Enums;

use App\Enums\EstadoDetalleAlquiler;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(EstadoDetalleAlquiler::class)]
class AlquilerDetalleEstadoTest extends TestCase
{
    public function test_define_los_tres_estados_de_un_equipo_del_alquiler(): void
    {
        $this->assertSame(['pendiente_entrega', 'entregado', 'devuelto'], EstadoDetalleAlquiler::valores());
    }

    #[DataProvider('comportamiento')]
    public function test_ca134_ca147_etiqueta_entrega_y_devolucion_de_cada_estado(
        EstadoDetalleAlquiler $estado,
        string $etiqueta,
        bool $seEntrega,
        bool $seDevuelve,
    ): void {
        $this->assertSame($etiqueta, $estado->etiqueta());
        $this->assertSame($seEntrega, $estado->puedeEntregarse());
        $this->assertSame($seDevuelve, $estado->puedeDevolverse());
    }

    public static function comportamiento(): array
    {
        return [
            'pendiente de entrega' => [EstadoDetalleAlquiler::PendienteEntrega, 'Pendiente de entrega', true, false],
            'entregado' => [EstadoDetalleAlquiler::Entregado, 'Entregado', false, true],
            'devuelto' => [EstadoDetalleAlquiler::Devuelto, 'Devuelto', false, false],
        ];
    }
}
