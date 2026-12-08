<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\AlquilerController;
use App\Models\Equipo;
use App\Models\Incidencia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConAlquileres;
use Tests\TestCase;

#[CoversClass(AlquilerController::class)]
class AlquilerControllerEntregasDevolucionesTest extends TestCase
{
    use InteractuaConAlquileres;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-12-14');
    }

    public function test_ca131_ca129_la_entrega_completa_deja_el_alquiler_activo_y_los_equipos_alquilados(): void
    {
        $a = Equipo::factory()->create();
        $b = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$a, $b]);
        $encargado = $this->encargado();

        $this->actingAs($encargado)
            ->postJson("/api/v1/alquileres/{$alquiler->id}/entregas", $this->datosEntrega([$a, $b]))
            ->assertCreated()
            ->assertJsonPath('data.estado', 'activo')
            ->assertJsonPath('data.estado_seguimiento', 'proximo_vencer')
            ->assertJsonPath('data.detalles.0.estado', 'entregado')
            ->assertJsonPath('data.entregas.0.fecha_entrega', '2026-12-12')
            ->assertJsonPath('data.entregas.0.nombre_receptor', 'Juan Pérez')
            ->assertJsonPath('data.entregas.0.responsable_entrega.id', $encargado->id)
            ->assertJsonPath('data.entregas.0.detalles.0.condicion', 'bueno')
            ->assertJsonPath('data.entregas.0.detalles.0.accesorios', 'Cuchara estándar');

        $this->assertSame('alquilado', $a->fresh()->estado->value);
        $this->assertSame('alquilado', $b->fresh()->estado->value);
    }

    public function test_ca133_una_entrega_parcial_deja_el_alquiler_pendiente(): void
    {
        $a = Equipo::factory()->create();
        $b = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$a, $b]);

        $this->actingAs($this->encargado())
            ->postJson("/api/v1/alquileres/{$alquiler->id}/entregas", $this->datosEntrega([$a]))
            ->assertCreated()
            ->assertJsonPath('data.estado', 'pendiente_entrega')
            ->assertJsonPath('data.estado_seguimiento', 'pendiente')
            ->assertJsonCount(1, 'data.entregas');
    }

    public function test_ca131_los_datos_invalidos_de_la_entrega_se_rechazan_con_errores_por_campo(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo]);
        $encargado = $this->encargado();

        $this->actingAs($encargado)->postJson("/api/v1/alquileres/{$alquiler->id}/entregas", [])
            ->assertStatus(422)->assertJsonValidationErrors(['fecha_entrega', 'detalles']);

        $datos = $this->datosEntrega([$equipo]);
        $datos['detalles'][0]['condicion'] = 'excelente';

        $this->actingAs($encargado)->postJson("/api/v1/alquileres/{$alquiler->id}/entregas", $datos)
            ->assertStatus(422)->assertJsonValidationErrors(['detalles.0.condicion']);

        $this->actingAs($encargado)
            ->postJson("/api/v1/alquileres/{$alquiler->id}/entregas", $this->datosEntrega([$equipo], ['fecha_entrega' => '2026-12-15']))
            ->assertStatus(422)->assertJsonValidationErrors(['fecha_entrega']);
    }

    public function test_ca132_ca134_un_equipo_ajeno_o_ya_entregado_se_rechaza(): void
    {
        $a = Equipo::factory()->create();
        $b = Equipo::factory()->create();
        $ajeno = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$a, $b]);
        $encargado = $this->encargado();

        $this->actingAs($encargado)->postJson("/api/v1/alquileres/{$alquiler->id}/entregas", $this->datosEntrega([$ajeno]))
            ->assertStatus(422)->assertJsonPath('codigo', 'EQUIPO_NO_PERTENECE_ALQUILER');

        $this->actingAs($encargado)->postJson("/api/v1/alquileres/{$alquiler->id}/entregas", $this->datosEntrega([$a]))->assertCreated();

        $this->actingAs($encargado)->postJson("/api/v1/alquileres/{$alquiler->id}/entregas", $this->datosEntrega([$a]))
            ->assertStatus(409)->assertJsonPath('codigo', 'DETALLE_YA_ENTREGADO');
    }

    public function test_ca128_un_equipo_que_dejo_de_estar_disponible_no_se_entrega(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo]);
        $equipo->forceFill(['estado' => 'mantenimiento'])->save();

        $this->actingAs($this->encargado())
            ->postJson("/api/v1/alquileres/{$alquiler->id}/entregas", $this->datosEntrega([$equipo]))
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'EQUIPOS_NO_ENTREGABLES')
            ->assertJsonPath('equipos.0.codigo', $equipo->codigo);

        $this->assertSame('pendiente_entrega', $alquiler->fresh()->estado->value);
    }

    public function test_ca131_un_alquiler_activo_no_admite_mas_entregas(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo], 'activo');

        $this->actingAs($this->encargado())
            ->postJson("/api/v1/alquileres/{$alquiler->id}/entregas", $this->datosEntrega([$equipo]))
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'ALQUILER_NO_ENTREGABLE');
    }

    public function test_ca145_ca149_ca152_la_devolucion_en_buen_estado_finaliza_el_alquiler_y_libera_el_equipo(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo], 'activo');
        $encargado = $this->encargado();

        $this->actingAs($encargado)
            ->postJson("/api/v1/alquileres/{$alquiler->id}/devoluciones", $this->datosDevolucion([$equipo]))
            ->assertCreated()
            ->assertJsonPath('data.estado', 'finalizado')
            ->assertJsonPath('data.estado_seguimiento', 'finalizado')
            ->assertJsonPath('data.detalles.0.estado', 'devuelto')
            ->assertJsonPath('data.devoluciones.0.fecha_devolucion', '2026-12-14')
            ->assertJsonPath('data.devoluciones.0.responsable_registro.id', $encargado->id)
            ->assertJsonPath('data.devoluciones.0.detalles.0.resultado', 'bueno')
            ->assertJsonPath('data.devoluciones.0.detalles.0.etiqueta_resultado', 'Buen estado');

        $this->assertSame('disponible', $equipo->fresh()->estado->value);

        $this->actingAs($encargado)
            ->getJson("/api/v1/equipos/{$equipo->id}/disponibilidad?inicio=2026-12-14&fin=2026-12-15")
            ->assertOk()
            ->assertJsonPath('data.disponible', true);
    }

    public function test_ca150_un_equipo_que_requiere_mantenimiento_queda_en_mantenimiento(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo], 'activo');

        $this->actingAs($this->encargado())
            ->postJson("/api/v1/alquileres/{$alquiler->id}/devoluciones", $this->datosDevolucion([$equipo], 'requiere_mantenimiento'))
            ->assertCreated()
            ->assertJsonPath('data.devoluciones.0.detalles.0.resultado', 'requiere_mantenimiento');

        $this->assertSame('mantenimiento', $equipo->fresh()->estado->value);
    }

    public function test_ca151_ca153_un_equipo_danado_queda_danado_y_la_respuesta_incluye_su_incidencia(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo], 'activo');

        $this->actingAs($this->encargado())
            ->postJson("/api/v1/alquileres/{$alquiler->id}/devoluciones", $this->datosDevolucion([$equipo], 'danado'))
            ->assertCreated()
            ->assertJsonPath('data.devoluciones.0.detalles.0.descripcion_dano', 'Daño en la cuchara')
            ->assertJsonPath('data.incidencias.0.estado', 'abierta')
            ->assertJsonPath('data.incidencias.0.equipo_id', $equipo->id);

        $this->assertSame('danado', $equipo->fresh()->estado->value);
        $this->assertSame(1, Incidencia::query()->where('alquiler_id', $alquiler->id)->count());
    }

    public function test_ca146_un_equipo_danado_sin_descripcion_responde_422_y_no_cambia_nada(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo], 'activo');
        $datos = $this->datosDevolucion([$equipo]);
        $datos['detalles'] = [$this->lineaDevolucion($equipo, 'danado', ['descripcion_dano' => null])];

        $this->actingAs($this->encargado())
            ->postJson("/api/v1/alquileres/{$alquiler->id}/devoluciones", $datos)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['detalles.0.descripcion_dano']);

        $this->assertSame('alquilado', $equipo->fresh()->estado->value);
        $this->assertDatabaseCount('devoluciones_alquiler', 0);
    }

    public function test_ca147_ca148_los_datos_invalidos_de_la_devolucion_se_rechazan(): void
    {
        $equipo = Equipo::factory()->create();
        $ajeno = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo], 'activo');
        $encargado = $this->encargado();

        $this->actingAs($encargado)->postJson("/api/v1/alquileres/{$alquiler->id}/devoluciones", [])
            ->assertStatus(422)->assertJsonValidationErrors(['fecha_devolucion', 'detalles']);

        $this->actingAs($encargado)->postJson("/api/v1/alquileres/{$alquiler->id}/devoluciones", $this->datosDevolucion([$ajeno]))
            ->assertStatus(422)->assertJsonPath('codigo', 'EQUIPO_NO_PERTENECE_ALQUILER');

        $this->actingAs($encargado)
            ->postJson("/api/v1/alquileres/{$alquiler->id}/devoluciones", $this->datosDevolucion([$equipo], 'bueno', ['fecha_devolucion' => '2026-12-15']))
            ->assertStatus(422)->assertJsonValidationErrors(['fecha_devolucion']);

        $this->actingAs($encargado)
            ->postJson("/api/v1/alquileres/{$alquiler->id}/devoluciones", $this->datosDevolucion([$equipo], 'bueno', ['fecha_devolucion' => '2026-12-09']))
            ->assertStatus(422)->assertJsonValidationErrors(['fecha_devolucion']);
    }

    public function test_ca147_un_equipo_ya_devuelto_y_un_alquiler_pendiente_se_rechazan(): void
    {
        $a = Equipo::factory()->create();
        $b = Equipo::factory()->create();
        $activo = $this->crearAlquiler([$a, $b], 'activo');
        $pendiente = $this->crearAlquiler([Equipo::factory()->create()]);
        $encargado = $this->encargado();

        $this->actingAs($encargado)->postJson("/api/v1/alquileres/{$activo->id}/devoluciones", $this->datosDevolucion([$a]))->assertCreated();

        $this->actingAs($encargado)->postJson("/api/v1/alquileres/{$activo->id}/devoluciones", $this->datosDevolucion([$a]))
            ->assertStatus(409)->assertJsonPath('codigo', 'DETALLE_YA_DEVUELTO');

        $this->actingAs($encargado)->postJson("/api/v1/alquileres/{$pendiente->id}/devoluciones", $this->datosDevolucion([$b]))
            ->assertStatus(422)->assertJsonPath('codigo', 'ALQUILER_NO_DEVOLVIBLE');
    }

    public function test_ca145_el_tecnico_y_el_asistente_no_registran_entregas_ni_devoluciones(): void
    {
        $equipo = Equipo::factory()->create();
        $pendiente = $this->crearAlquiler([$equipo]);
        $activo = $this->crearAlquiler([Equipo::factory()->create()], 'activo');

        foreach ([$this->tecnico(), $this->asistente()] as $usuario) {
            $this->actingAs($usuario)->postJson("/api/v1/alquileres/{$pendiente->id}/entregas", $this->datosEntrega([$equipo]))->assertForbidden();
            $this->actingAs($usuario)->postJson("/api/v1/alquileres/{$activo->id}/devoluciones", [])->assertForbidden();
        }

        $this->assertDatabaseCount('entregas', 0);
        $this->assertDatabaseCount('devoluciones_alquiler', 0);
    }
}
