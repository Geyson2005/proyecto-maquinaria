<?php

namespace Tests\Feature;

use App\Models\Alquiler;
use App\Models\Equipo;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperacionesMantenimientoPagoTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_cierre_del_mantenimiento_libera_el_equipo_y_actualiza_el_panel(): void
    {
        $tecnico = Usuario::factory()->tecnico()->create();
        $equipo = Equipo::factory()->create();
        $this->actingAs($tecnico);
        $datos = [
            'equipo_id' => $equipo->id,
            'tipo' => 'preventivo',
            'fecha_inicio' => now()->addDay()->toDateString(),
            'descripcion' => 'Revisión del motor',
            'tecnico_id' => $tecnico->id,
        ];
        $id = $this->postJson('/api/v1/mantenimientos', $datos)->assertCreated()->json('data.id');
        $ruta = "/api/v1/mantenimientos/{$id}";
        $this->postJson('/api/v1/mantenimientos', $datos)->assertConflict();
        $this->postJson($ruta.'/iniciar')->assertOk()->assertJsonPath('data.estado', 'en_curso');
        $this->postJson($ruta.'/iniciar')->assertUnprocessable();
        $this->postJson($ruta.'/completar', ['notas_cierre' => 'Equipo revisado'])
            ->assertOk()->assertJsonPath('data.equipo_liberado', true);
        $this->getJson("/api/v1/equipos/{$equipo->id}/mantenimientos")
            ->assertOk()->assertJsonPath('data.0.estado', 'completado');
        $this->getJson('/api/v1/panel')->assertOk()->assertJsonMissingPath('data.pagos');
    }

    public function test_registrar_y_anular_un_pago_actualiza_la_ficha_y_el_panel(): void
    {
        $this->actingAs(Usuario::factory()->administrador()->create());
        $alquiler = Alquiler::factory()->create(['monto_total' => '100.00']);
        $ruta = "/api/v1/alquileres/{$alquiler->id}";
        $datos = ['monto' => 35, 'metodo' => 'efectivo', 'fecha_pago' => now()->subDay()->toDateString()];
        $id = $this->postJson($ruta.'/pagos', $datos)->assertCreated()
            ->assertJsonPath('resumen_alquiler.saldo', '65.00')->json('data.id');
        $this->getJson($ruta)->assertOk()->assertJsonPath('data.estado_cobranza', 'parcial');
        $this->getJson('/api/v1/panel')->assertOk()->assertJsonPath('data.pagos.total_por_cobrar', '65.00');
        $this->postJson("/api/v1/pagos/{$id}/anular", ['motivo' => 'Registro duplicado'])
            ->assertOk()->assertJsonPath('resumen_alquiler.saldo', '100.00');
        $this->getJson('/api/v1/pagos?estado=anulado')->assertOk()->assertJsonPath('data.0.id', $id);
    }
}
