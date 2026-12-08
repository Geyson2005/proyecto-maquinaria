<?php

namespace Tests\Feature\Services\RentalRequests;

use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use App\Services\RentalRequests\ServicioCotizacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConReservas;
use Tests\TestCase;

#[CoversClass(ServicioCotizacion::class)]
class CotizacionServicioTest extends TestCase
{
    use InteractuaConReservas;
    use RefreshDatabase;

    private ServicioCotizacion $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->servicio = new ServicioCotizacion;
    }

    public function test_ca117_calcula_tarifa_por_dias_inclusivos_y_el_total(): void
    {
        $uno = Equipo::factory()->create(['codigo' => 'EXC-001', 'tarifa_diaria' => 950]);
        $otro = Equipo::factory()->create(['codigo' => 'GEN-001', 'tarifa_diaria' => 350.5]);
        $solicitud = $this->crearSolicitud([$uno, $otro], 'pendiente', '2026-12-10', '2026-12-15');

        $cotizacion = $this->servicio->paraSolicitud($solicitud);

        $this->assertSame(6, $cotizacion['dias']);
        $this->assertSame('950.00', $cotizacion['lineas'][0]['tarifa_diaria']);
        $this->assertSame('5700.00', $cotizacion['lineas'][0]['subtotal']);
        $this->assertSame('2103.00', $cotizacion['lineas'][1]['subtotal']);
        $this->assertSame('7803.00', $cotizacion['total']);
        $this->assertTrue($cotizacion['completa']);
    }

    public function test_ca117_un_periodo_de_un_solo_dia_cuenta_como_un_dia(): void
    {
        $equipo = Equipo::factory()->create(['tarifa_diaria' => 120]);
        $solicitud = $this->crearSolicitud([$equipo], 'pendiente', '2026-12-10', '2026-12-10');

        $cotizacion = $this->servicio->paraSolicitud($solicitud);

        $this->assertSame(1, $cotizacion['dias']);
        $this->assertSame('120.00', $cotizacion['total']);
    }

    public function test_ca118_un_equipo_sin_tarifa_se_informa_y_la_cotizacion_queda_incompleta(): void
    {
        $conTarifa = Equipo::factory()->create(['tarifa_diaria' => 100]);
        $sinTarifa = Equipo::factory()->create(['codigo' => 'SIN-001', 'tarifa_diaria' => null]);
        $solicitud = $this->crearSolicitud([$conTarifa, $sinTarifa], 'pendiente', '2026-12-10', '2026-12-11');

        $cotizacion = $this->servicio->paraSolicitud($solicitud);

        $this->assertFalse($cotizacion['completa']);
        $this->assertSame('SIN-001', $cotizacion['no_calculable'][0]['codigo']);
        $this->assertSame('El equipo no tiene tarifa diaria registrada.', $cotizacion['no_calculable'][0]['motivo']);
        $this->assertSame('200.00', $cotizacion['total']);
    }

    public function test_ca118_una_categoria_sin_equipos_asignados_no_se_puede_calcular(): void
    {
        $categoria = CategoriaEquipo::factory()->create(['nombre' => 'Excavadoras']);
        $solicitud = $this->crearSolicitud([]);
        $solicitud->detalles()->create(['categoria_id' => $categoria->id, 'cantidad' => 2]);

        $cotizacion = $this->servicio->paraSolicitud($solicitud);

        $this->assertFalse($cotizacion['completa']);
        $this->assertSame('Categoría Excavadoras (x2)', $cotizacion['no_calculable'][0]['nombre']);
    }

    public function test_ca119_el_documento_muestra_el_cliente_los_equipos_y_los_importes(): void
    {
        $equipo = Equipo::factory()->create(['codigo' => 'EXC-001', 'nombre' => 'Excavadora 320', 'tarifa_diaria' => 950]);
        $solicitud = $this->crearSolicitud([$equipo], 'pendiente', '2026-12-10', '2026-12-15');

        $html = $this->servicio->documento($solicitud);

        $this->assertStringContainsString($solicitud->codigo, $html);
        $this->assertStringContainsString($solicitud->cliente->nombre, $html);
        $this->assertStringContainsString('EXC-001', $html);
        $this->assertStringContainsString('Excavadora 320', $html);
        $this->assertStringContainsString('5700.00', $html);
        $this->assertStringContainsString('<title>', $html);
        $this->assertStringContainsString('font-size:', $html);
        $this->assertStringNotContainsString('font-tamano:', $html);
        $this->assertStringContainsString('10/12/2026 – 15/12/2026', $html);
    }

    public function test_ca120_el_documento_indica_que_no_tiene_valor_tributario_y_no_habla_de_factura(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create(['tarifa_diaria' => 100])]);

        $html = $this->servicio->documento($solicitud);

        $this->assertStringContainsString('Cotización preliminar, sin valor tributario', $html);
        $this->assertStringNotContainsStringIgnoringCase('factura', $html);
    }

    public function test_ca119_el_documento_escapa_el_html_de_los_datos(): void
    {
        $equipo = Equipo::factory()->create(['nombre' => '<script>alert(1)</script>', 'tarifa_diaria' => 100]);
        $solicitud = $this->crearSolicitud([$equipo]);

        $html = $this->servicio->documento($solicitud);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_ca118_no_se_genera_el_documento_si_la_cotizacion_esta_incompleta(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create(['tarifa_diaria' => null])]);

        $datos = $this->assertViolacion(fn () => $this->servicio->documento($solicitud), 'COTIZACION_INCOMPLETA', 422);

        $this->assertCount(1, $datos['detalles']);
    }
}
