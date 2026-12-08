<?php

namespace Tests\Feature\Database;

use App\Enums\EstadoAlquiler;
use App\Models\Alquiler;
use App\Models\Cliente;
use App\Models\DetalleAlquiler;
use App\Models\Equipo;
use App\Models\Incidencia;
use App\Models\Reserva;
use App\Models\SolicitudAlquiler;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(Alquiler::class)]
#[CoversClass(DetalleAlquiler::class)]
class AlquilerModeloTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca121_un_alquiler_desde_reserva_conoce_su_cliente_su_reserva_y_su_solicitud(): void
    {
        $solicitud = SolicitudAlquiler::factory()->aprobada()->entreFechas('2026-12-10', '2026-12-15')->create();
        $reserva = Reserva::factory()->paraSolicitud($solicitud)->create();

        $alquiler = Alquiler::factory()->desdeReserva($reserva)->create();

        $this->assertTrue($alquiler->reserva->is($reserva));
        $this->assertTrue($alquiler->solicitudAlquiler->is($solicitud));
        $this->assertTrue($alquiler->cliente->is($solicitud->cliente));
        $this->assertSame('2026-12-15', $alquiler->fresh()->fecha_devolucion_prevista->toDateString());
    }

    public function test_ca122_un_alquiler_directo_no_tiene_reserva_ni_solicitud(): void
    {
        $cliente = Cliente::factory()->create();

        $alquiler = Alquiler::factory()->create(['cliente_id' => $cliente->id]);

        $this->assertNull($alquiler->reserva);
        $this->assertNull($alquiler->solicitudAlquiler);
        $this->assertTrue($alquiler->cliente->is($cliente));
    }

    public function test_ca100_guarda_quien_lo_creo_lo_modifico_y_lo_cancelo(): void
    {
        $creador = Usuario::factory()->encargadoAlquileres()->create();
        $editor = Usuario::factory()->administrador()->create();
        $quien = Usuario::factory()->administrador()->create();

        $alquiler = Alquiler::factory()->cancelado()->create([
            'creado_por' => $creador->id, 'actualizado_por' => $editor->id, 'cancelado_por' => $quien->id,
        ]);

        $this->assertTrue($alquiler->creador->is($creador));
        $this->assertTrue($alquiler->actualizador->is($editor));
        $this->assertTrue($alquiler->cancelador->is($quien));
        $this->assertSame('Cancelado en una prueba', $alquiler->motivo_cancelacion);
    }

    public function test_ca121_tiene_items_y_cada_item_conoce_su_equipo(): void
    {
        $alquiler = Alquiler::factory()->create();
        $uno = Equipo::factory()->create();
        $otro = Equipo::factory()->create();

        $alquiler->detalles()->create(['equipo_id' => $uno->id]);
        $alquiler->detalles()->create(['equipo_id' => $otro->id]);

        $this->assertCount(2, $alquiler->detalles);
        $this->assertTrue($alquiler->detalles->first()->alquiler->is($alquiler));
        $this->assertEqualsCanonicalizing([$uno->id, $otro->id], $alquiler->detalles->pluck('equipo_id')->all());
    }

    public function test_ca129_el_estado_y_el_monto_se_guardan_y_se_leen_con_su_tipo(): void
    {
        $alquiler = Alquiler::factory()->activo()->create(['monto_total' => 1500.5])->fresh();

        $this->assertSame(EstadoAlquiler::Activo, $alquiler->estado);
        $this->assertSame('1500.50', $alquiler->monto_total);
        $this->assertSame(Alquiler::MONTO_MANUAL, $alquiler->origen_monto);
    }

    public function test_ca137_los_scopes_filtran_por_estado(): void
    {
        Alquiler::factory()->count(2)->create();
        Alquiler::factory()->activo()->create();
        Alquiler::factory()->finalizado()->create();
        Alquiler::factory()->cancelado()->create();

        $this->assertSame(2, Alquiler::query()->pendienteEntrega()->count());
        $this->assertSame(1, Alquiler::query()->activo()->count());
    }

    public function test_ca152_un_alquiler_finalizado_guarda_la_fecha_de_cierre(): void
    {
        $alquiler = Alquiler::factory()->finalizado()->create()->fresh();

        $this->assertSame(EstadoAlquiler::Finalizado, $alquiler->estado);
        $this->assertNotNull($alquiler->completado_en);
    }

    public function test_ca153_tiene_incidencias_asociadas(): void
    {
        $alquiler = Alquiler::factory()->create();

        Incidencia::factory()->create(['alquiler_id' => $alquiler->id]);
        Incidencia::factory()->create();

        $this->assertCount(1, $alquiler->incidencias);
    }

    public function test_los_campos_protegidos_no_se_asignan_en_masa_al_crear_con_el_modelo(): void
    {
        $cliente = Cliente::factory()->create();
        $creador = Usuario::factory()->encargadoAlquileres()->create();

        $alquiler = new Alquiler(['cliente_id' => $cliente->id, 'fecha_inicio' => '2026-12-01', 'fecha_devolucion_prevista' => '2026-12-05', 'estado' => 'finalizado']);
        $alquiler->forceFill(['codigo' => 'ALQ-000099', 'creado_por' => $creador->id])->save();

        $this->assertSame(EstadoAlquiler::PendienteEntrega, $alquiler->fresh()->estado);
    }
}
