<?php

namespace Tests\Feature\Database;

use App\Enums\CondicionEquipo;
use App\Models\Alquiler;
use App\Models\ArchivoEvidencia;
use App\Models\DetalleAlquiler;
use App\Models\DetalleEntrega;
use App\Models\Entrega;
use App\Models\Incidencia;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(Entrega::class)]
#[CoversClass(DetalleEntrega::class)]
#[CoversClass(ArchivoEvidencia::class)]
class EntregaModeloTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca131_pertenece_al_alquiler_y_conoce_al_responsable(): void
    {
        $alquiler = Alquiler::factory()->create();
        $responsable = Usuario::factory()->encargadoAlquileres()->create();

        $entrega = Entrega::factory()->create(['alquiler_id' => $alquiler->id, 'entregado_por' => $responsable->id]);

        $this->assertTrue($entrega->alquiler->is($alquiler));
        $this->assertTrue($entrega->responsableEntrega->is($responsable));
        $this->assertSame('2026-12-01', $entrega->fresh()->fecha_entrega->toDateString());
        $this->assertCount(1, $alquiler->entregas);
    }

    public function test_ca131_guarda_condicion_accesorios_y_observaciones_por_equipo(): void
    {
        $entrega = Entrega::factory()->create();
        $detalle = DetalleAlquiler::factory()->create(['alquiler_id' => $entrega->alquiler_id]);

        $linea = $entrega->detalles()->make(['condicion' => 'regular', 'accesorios' => 'Cuchara estándar', 'observaciones' => 'Rayones']);
        $linea->forceFill(['detalle_alquiler_id' => $detalle->id])->save();

        $linea = $linea->fresh();

        $this->assertSame(CondicionEquipo::Regular, $linea->condicion);
        $this->assertTrue($linea->detalleAlquiler->is($detalle));
        $this->assertTrue($linea->entrega->is($entrega));
        $this->assertCount(1, $entrega->detalles);
    }

    public function test_ca133_un_alquiler_tiene_varias_entregas(): void
    {
        $alquiler = Alquiler::factory()->create();

        Entrega::factory()->count(2)->create(['alquiler_id' => $alquiler->id]);

        $this->assertCount(2, $alquiler->entregas);
    }

    public function test_ca135_las_fotografias_de_la_entrega_no_se_mezclan_con_las_de_una_incidencia(): void
    {
        $entrega = Entrega::factory()->create();
        $incidencia = Incidencia::factory()->create();

        ArchivoEvidencia::factory()->create(['tipo_entidad' => 'entrega', 'entidad_id' => $entrega->id]);
        ArchivoEvidencia::factory()->paraIncidencia($incidencia)->create(['entidad_id' => $entrega->id]);

        $this->assertCount(1, $entrega->evidencias);
        $this->assertSame('entrega', $entrega->evidencias->first()->tipo_entidad);
    }

    public function test_ca135_la_fotografia_guarda_su_tamano_como_entero_y_quien_la_cargo(): void
    {
        $evidencia = ArchivoEvidencia::factory()->create(['tamano' => '4096'])->fresh();

        $this->assertSame(4096, $evidencia->tamano);
        $this->assertNotNull($evidencia->responsableSubida);
    }
}
