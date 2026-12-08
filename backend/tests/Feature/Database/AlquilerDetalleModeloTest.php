<?php

namespace Tests\Feature\Database;

use App\Enums\EstadoDetalleAlquiler;
use App\Models\BloqueoDisponibilidad;
use App\Models\DetalleAlquiler;
use App\Models\DetalleDevolucion;
use App\Models\DetalleEntrega;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(DetalleAlquiler::class)]
class AlquilerDetalleModeloTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca131_el_estado_y_las_fechas_se_guardan_y_se_leen_con_su_tipo(): void
    {
        $detalle = DetalleAlquiler::factory()->devuelto()->create()->fresh();

        $this->assertSame(EstadoDetalleAlquiler::Devuelto, $detalle->estado);
        $this->assertSame('2026-12-01', $detalle->fecha_entrega->toDateString());
        $this->assertSame('2026-12-05', $detalle->fecha_devolucion->toDateString());
    }

    public function test_ca107_cada_item_conoce_su_bloqueo_de_disponibilidad_y_viceversa(): void
    {
        $detalle = DetalleAlquiler::factory()->create();

        $bloqueo = BloqueoDisponibilidad::create([
            'equipo_id' => $detalle->equipo_id,
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2026-12-05',
            'detalle_alquiler_id' => $detalle->id,
        ]);

        $this->assertTrue($detalle->bloqueoDisponibilidad->is($bloqueo));
        $this->assertTrue($bloqueo->detalleAlquiler->is($detalle));
    }

    public function test_ca131_ca145_conoce_su_entrega_y_su_devolucion(): void
    {
        $detalle = DetalleAlquiler::factory()->entregado()->create();

        $this->assertNull($detalle->detalleEntrega);
        $this->assertNull($detalle->detalleDevolucion);

        DetalleEntrega::factory()->create(['detalle_alquiler_id' => $detalle->id]);
        DetalleDevolucion::factory()->create(['detalle_alquiler_id' => $detalle->id]);

        $detalle->refresh();

        $this->assertTrue($detalle->detalleEntrega->detalleAlquiler->is($detalle));
        $this->assertTrue($detalle->detalleDevolucion->detalleAlquiler->is($detalle));
    }

    public function test_el_rental_id_no_se_asigna_en_masa(): void
    {
        $detalle = new DetalleAlquiler(['equipo_id' => 7, 'alquiler_id' => 9, 'estado' => 'devuelto']);

        $this->assertSame(7, $detalle->equipo_id);
        $this->assertNull($detalle->alquiler_id);
        $this->assertNull($detalle->estado);
    }
}
