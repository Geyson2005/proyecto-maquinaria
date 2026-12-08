<?php

namespace Tests\Feature\Database;

use App\Enums\CondicionEquipo;
use App\Enums\ResultadoDevolucion;
use App\Models\Alquiler;
use App\Models\DetalleAlquiler;
use App\Models\DetalleDevolucion;
use App\Models\DevolucionAlquiler;
use App\Models\Incidencia;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(DevolucionAlquiler::class)]
#[CoversClass(DetalleDevolucion::class)]
class AlquilerDevolucionModeloTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca145_pertenece_al_alquiler_y_conoce_a_quien_la_registro(): void
    {
        $alquiler = Alquiler::factory()->create();
        $quien = Usuario::factory()->encargadoAlquileres()->create();

        $devolucion = DevolucionAlquiler::factory()->create(['alquiler_id' => $alquiler->id, 'registrado_por' => $quien->id]);

        $this->assertTrue($devolucion->alquiler->is($alquiler));
        $this->assertTrue($devolucion->responsableRegistro->is($quien));
        $this->assertSame('2026-12-05', $devolucion->fresh()->fecha_devolucion->toDateString());
        $this->assertCount(1, $alquiler->devoluciones);
    }

    public function test_ca145_guarda_la_condicion_y_el_resultado_de_cada_equipo_como_enum(): void
    {
        $devolucion = DevolucionAlquiler::factory()->create();
        $detalle = DetalleAlquiler::factory()->create(['alquiler_id' => $devolucion->alquiler_id]);

        $linea = $devolucion->detalles()->make([
            'condicion' => 'malo', 'resultado' => 'danado', 'accesorios' => 'Sin cuchara', 'descripcion_dano' => 'Daño en la cuchara',
        ]);
        $linea->forceFill(['detalle_alquiler_id' => $detalle->id])->save();

        $linea = $linea->fresh();

        $this->assertSame(CondicionEquipo::Malo, $linea->condicion);
        $this->assertSame(ResultadoDevolucion::Danado, $linea->resultado);
        $this->assertTrue($linea->devolucionAlquiler->is($devolucion));
        $this->assertTrue($linea->detalleAlquiler->is($detalle));
        $this->assertCount(1, $devolucion->detalles);
    }

    public function test_ca149_ca150_ca151_los_estados_de_la_fabrica_cumplen_las_restricciones_de_la_base(): void
    {
        $bueno = DetalleDevolucion::factory()->create()->fresh();
        $mantenimiento = DetalleDevolucion::factory()->requiereMantenimiento()->create()->fresh();
        $danado = DetalleDevolucion::factory()->danado()->create()->fresh();
        $faltante = DetalleDevolucion::factory()->conElementosFaltantes()->create()->fresh();

        $this->assertSame(ResultadoDevolucion::Bueno, $bueno->resultado);
        $this->assertSame(ResultadoDevolucion::RequiereMantenimiento, $mantenimiento->resultado);
        $this->assertSame(ResultadoDevolucion::Danado, $danado->resultado);
        $this->assertSame('Falta la llave de ruedas', $faltante->elementos_faltantes);
    }

    public function test_ca153_un_daño_devuelto_conoce_su_incidencia(): void
    {
        $linea = DetalleDevolucion::factory()->danado()->create();

        $incidencia = Incidencia::factory()->desdeDevolucion($linea)->create();

        $this->assertTrue($linea->incidencia->is($incidencia));
        $this->assertTrue($incidencia->detalleDevolucion->is($linea));
        $this->assertSame('devolucion', $incidencia->fresh()->origen);
    }

    public function test_los_campos_protegidos_no_se_asignan_en_masa(): void
    {
        $linea = new DetalleDevolucion(['resultado' => 'bueno', 'detalle_alquiler_id' => 9, 'devolucion_alquiler_id' => 8]);

        $this->assertSame(ResultadoDevolucion::Bueno, $linea->resultado);
        $this->assertNull($linea->detalle_alquiler_id);
        $this->assertNull($linea->devolucion_alquiler_id);
    }
}
