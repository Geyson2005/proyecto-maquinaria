<?php

namespace Tests\Feature;

use App\Models\Alquiler;
use App\Models\BloqueoDisponibilidad;
use App\Models\Equipo;
use App\Models\Incidencia;
use App\Models\Mantenimiento;
use App\Models\Pago;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractuaConEquipos;
use Tests\TestCase;

class MantenimientoCobranzaAceptacionTest extends TestCase
{
    use InteractuaConEquipos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fijarHoy('2026-12-01');
        $this->actingAs($this->administrador());
    }

    public function test_ca164_ca165_ca166_valida_programa_y_rechaza_periodos_ocupados(): void
    {
        $this->postJson('/api/v1/mantenimientos', [])->assertJsonValidationErrors(['equipo_id', 'tipo', 'fecha_inicio', 'descripcion', 'tecnico_id']);
        $this->assertDatabaseCount('mantenimientos', 0);
        $equipo = Equipo::factory()->create();
        $datos = ['equipo_id' => $equipo->id, 'tipo' => 'correctivo', 'fecha_inicio' => '2026-12-10',
            'descripcion' => 'Cambiar el motor', 'tecnico_id' => $this->tecnico()->id, 'notas' => 'Taller'];
        foreach (['reserva', 'alquiler'] as $origen) {
            $bloqueo = $this->bloquear($equipo, '2026-12-10', '2026-12-12', $origen);
            $this->postJson('/api/v1/mantenimientos', $datos)->assertConflict()->assertJsonStructure(['conflictos' => [['codigo']]]);
            $bloqueo->update(['liberado_en' => now(), 'motivo_liberacion' => 'Fin de prueba']);
        }
        $id = $this->postJson('/api/v1/mantenimientos', $datos)->assertCreated()->assertJsonPath('data.estado', 'programado')->json('data.id');
        $this->assertDatabaseHas('bloqueos_disponibilidad', ['mantenimiento_id' => $id, 'equipo_id' => $equipo->id, 'liberado_en' => null]);
    }

    public function test_ca167_ca168_ca169_el_cierre_libera_el_periodo_y_respeta_las_incidencias(): void
    {
        foreach ([false, true] as $conIncidencia) {
            $equipo = Equipo::factory()->create();
            $mantenimiento = Mantenimiento::factory()->create(['equipo_id' => $equipo->id]);
            $bloqueo = BloqueoDisponibilidad::factory()->paraMantenimiento()->create(['equipo_id' => $equipo->id, 'mantenimiento_id' => $mantenimiento->id]);
            $ruta = '/api/v1/mantenimientos/'.$mantenimiento->id;
            $this->postJson($ruta.'/iniciar')->assertOk();
            $this->assertSame('mantenimiento', $equipo->fresh()->estado->value);
            if ($conIncidencia) {
                Incidencia::factory()->create(['equipo_id' => $equipo->id]);
            }
            $respuesta = $this->postJson($ruta.'/completar')->assertOk()->assertJsonPath('data.equipo_liberado', ! $conIncidencia);
            $this->assertNotNull($bloqueo->fresh()->liberado_en);
            $this->assertNotNull($mantenimiento->fresh()->completado_en);
            $this->assertSame($conIncidencia ? 'mantenimiento' : 'disponible', $equipo->fresh()->estado->value);
            $respuesta->assertJsonCount($conIncidencia ? 1 : 0, 'data.incidencias_bloqueantes');
        }
    }

    public function test_ca170_ca171_ca172_historial_paginado_proxima_fecha_y_filtros(): void
    {
        $equipo = Equipo::factory()->create();
        $ruta = '/api/v1/equipos/'.$equipo->id.'/mantenimientos';
        $this->getJson($ruta)->assertOk()->assertJsonPath('fecha_proximo_mantenimiento', null);
        $m = Mantenimiento::factory()->preventivo()->completado()->conProximaFecha('2027-01-10')->create(['equipo_id' => $equipo->id]);
        Mantenimiento::factory()->correctivo()->create();
        $this->getJson($ruta)->assertOk()->assertJsonPath('fecha_proximo_mantenimiento', '2027-01-10')
            ->assertJsonStructure(['meta', 'data' => [['tipo', 'fecha_inicio', 'fecha_fin', 'tecnico', 'notas']]]);
        $this->getJson('/api/v1/mantenimientos?tipo=preventivo&estado=completado&desde=2026-01-01&hasta=2027-01-01&equipo_id='.$equipo->id)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $m->id);
    }

    public function test_ca173_ca174_ca175_ca176_valida_importe_referencia_y_audita_el_pago(): void
    {
        $alquiler = Alquiler::factory()->create(['monto_total' => 100]);
        $ruta = '/api/v1/alquileres/'.$alquiler->id.'/pagos';
        $datos = ['metodo' => 'transferencia', 'fecha_pago' => '2026-12-01', 'monto' => 45, 'referencia' => 'OP-45'];
        foreach ([0, -1, 'abc'] as $monto) {
            $this->postJson($ruta, ['monto' => $monto] + $datos)->assertJsonValidationErrors('monto');
        }
        $this->postJson($ruta, ['monto' => 101] + $datos)->assertUnprocessable()->assertJsonPath('codigo', 'PAGO_SUPERA_SALDO');
        foreach (['transferencia', 'deposito'] as $metodo) {
            $this->postJson($ruta, ['referencia' => null, 'metodo' => $metodo] + $datos)->assertJsonValidationErrors('referencia');
        }
        $id = $this->postJson($ruta, $datos)->assertCreated()->assertJsonPath('data.alquiler_id', $alquiler->id)->json('data.id');
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'pago.registrado', 'entidad_id' => $id]);
    }

    public function test_ca177_ca178_ca179_ca180_ca181_ca182_la_anulacion_exige_rol_y_motivo_y_recalcula_el_saldo(): void
    {
        $alquiler = Alquiler::factory()->create(['monto_total' => 100]);
        $ruta = '/api/v1/alquileres/'.$alquiler->id;
        $this->getJson($ruta)->assertJsonPath('data.total_pagado', '0.00')->assertJsonPath('data.saldo', '100.00');
        $pago = Pago::factory()->paraAlquiler($alquiler)->monto(35)->create();
        Pago::factory()->paraAlquiler($alquiler)->monto(20)->create();
        $anular = '/api/v1/pagos/'.$pago->id.'/anular';
        $this->postJson($anular)->assertJsonValidationErrors('motivo');
        $this->actingAs($this->encargado())->postJson($anular, ['motivo' => 'Duplicado'])->assertForbidden();
        $this->getJson($ruta)->assertJsonPath('data.total_pagado', '55.00')->assertJsonPath('data.saldo', '45.00');
        $this->actingAs($this->administrador())->postJson($anular, ['motivo' => 'Duplicado'])->assertOk()->assertJsonPath('data.estado', 'anulado');
        $this->getJson($ruta)->assertJsonPath('data.total_pagado', '20.00')->assertJsonPath('data.saldo', '80.00');
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'pago.anulado', 'entidad_id' => $pago->id]);
    }

    public function test_ca183_ca184_ca185_el_panel_actualiza_los_totales_de_equipos_y_alquileres(): void
    {
        $equipo = Equipo::factory()->create();
        Alquiler::factory()->activo()->entreFechas('2026-11-01', '2026-11-15')->create();
        $respuesta = $this->getJson('/api/v1/panel')->assertOk()->assertJsonPath('data.alquileres.atrasado', 1)->assertJsonPath('data.alquileres.activo', 1);
        $this->assertSame(1, collect($respuesta->json('data.equipos.por_estado'))->pluck('cantidad', 'estado')['disponible']);
        $equipo->forceFill(['estado' => 'inactivo'])->save();
        $estados = collect($this->getJson('/api/v1/panel')->json('data.equipos.por_estado'))->pluck('cantidad', 'estado');
        $this->assertSame(0, $estados['disponible']);
        $this->assertSame(1, $estados['inactivo']);
    }

    public function test_ca186_ca187_el_tecnico_ve_sus_mantenimientos_ordenados_por_fecha(): void
    {
        $tarde = Mantenimiento::factory()->entreFechas('2026-12-20', '2026-12-25')->create();
        $primero = Mantenimiento::factory()->enCurso()->entreFechas('2026-12-10', '2026-12-12')->create();
        $this->actingAs($this->tecnico())->getJson('/api/v1/panel')->assertOk()->assertJsonMissingPath('data.pagos')
            ->assertJsonPath('data.mantenimiento.activo.0.id', $primero->id)->assertJsonPath('data.mantenimiento.activo.1.id', $tarde->id)
            ->assertJsonStructure(['data' => ['mantenimiento' => ['activo' => [['equipos', 'tipo', 'tecnico']]]]]);
    }

    public function test_ca188_ca189_el_panel_separa_saldo_total_y_cobros_del_periodo(): void
    {
        $alquiler = Alquiler::factory()->create(['monto_total' => 100]);
        Pago::factory()->paraAlquiler($alquiler)->monto(15)->create(['fecha_pago' => '2026-11-25']);
        Pago::factory()->paraAlquiler($alquiler)->monto(20)->create(['fecha_pago' => '2026-12-01']);
        $this->getJson('/api/v1/panel?desde=2026-12-01&hasta=2026-12-05')->assertOk()
            ->assertJsonPath('data.pagos.total_por_cobrar', '65.00')->assertJsonPath('data.pagos.pendientes.0.alquiler_id',$alquiler->id)
            ->assertJsonPath('data.pagos.cobrado_en_periodo','20.00')->assertJsonPath('data.pagos.pagos_en_periodo',1);
    }
}
