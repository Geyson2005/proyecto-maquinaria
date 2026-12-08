<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\EquipoController;
use App\Models\Equipo;
use App\Models\HistorialEstadoEquipo;
use App\Services\Equipment\ServicioEquipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractuaConEquipos;
use Tests\TestCase;

#[CoversClass(EquipoController::class)]
class EquipoControllerEstadoTest extends TestCase
{
    use InteractuaConEquipos;
    use RefreshDatabase;

    public static function transicionesValidas(): array
    {
        return [
            'disponible a mantenimiento' => ['disponible', 'mantenimiento'],
            'disponible a inactivo' => ['disponible', 'inactivo'],
            'mantenimiento a disponible' => ['mantenimiento', 'disponible'],
            'mantenimiento a inactivo' => ['mantenimiento', 'inactivo'],
            'dañado a inactivo' => ['danado', 'inactivo'],
            'inactivo a disponible' => ['inactivo', 'disponible'],
        ];
    }

    #[DataProvider('transicionesValidas')]
    public function test_ca069_una_transicion_valida_cambia_el_estado_y_queda_registrada(string $inicial, string $destino): void
    {
        $equipo = Equipo::factory()->create(['estado' => $inicial]);

        $this->actingAs($this->administrador())
            ->patchJson("/api/v1/equipos/{$equipo->id}/estado", ['estado' => $destino, 'motivo' => 'Motivo de prueba'])
            ->assertOk()
            ->assertJsonPath('data.estado', $destino);

        $registro = HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->sole();

        $this->assertSame($inicial, $registro->estado_anterior->value);
        $this->assertSame($destino, $registro->estado_nuevo->value);
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'equipo.estado_cambiado', 'entidad_id' => $equipo->id]);
    }

    public static function transicionesInvalidas(): array
    {
        return [
            'dañado a disponible sin mantenimiento' => ['danado', 'disponible'],
            'dañado a mantenimiento (lo hace el flujo de mantenimiento)' => ['danado', 'mantenimiento'],
            'alquilado a inactivo' => ['alquilado', 'inactivo'],
            'alquilado a disponible (lo hace la devolución)' => ['alquilado', 'disponible'],
            'alquilado a mantenimiento (lo hace la devolución)' => ['alquilado', 'mantenimiento'],
            'disponible a disponible' => ['disponible', 'disponible'],
            'inactivo a mantenimiento' => ['inactivo', 'mantenimiento'],
            'inactivo a inactivo' => ['inactivo', 'inactivo'],
            'mantenimiento a mantenimiento' => ['mantenimiento', 'mantenimiento'],
        ];
    }

    #[DataProvider('transicionesInvalidas')]
    public function test_ca070_una_transicion_invalida_responde_422_y_el_estado_no_cambia(string $inicial, string $destino): void
    {
        $equipo = Equipo::factory()->create(['estado' => $inicial]);

        $this->actingAs($this->administrador())
            ->patchJson("/api/v1/equipos/{$equipo->id}/estado", ['estado' => $destino, 'motivo' => 'Motivo de prueba'])
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'TRANSICION_ESTADO_INVALIDA');

        $this->assertSame($inicial, $equipo->fresh()->estado->value);
        $this->assertSame(0, HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->count());
        $this->assertDatabaseMissing('registros_auditoria', ['accion' => 'equipo.estado_cambiado']);
    }

    public function test_ca070_rechaza_el_cambio_de_danado_a_disponible(): void
    {
        $equipo = Equipo::factory()->danado()->create([
            'codigo' => 'PAL-001',
            'nombre' => 'Pala mecánica',
        ]);

        $this->actingAs($this->administrador())
            ->patchJson("/api/v1/equipos/{$equipo->id}/estado", [
                'estado' => 'disponible',
            ])
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'TRANSICION_ESTADO_INVALIDA')
            ->assertJsonPath('message', 'No se puede cambiar el estado del equipo de «Dañado» a «Disponible».');
        $this->assertSame('danado', $equipo->fresh()->estado->value);
        $this->assertSame(0, HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->count());
        $this->assertDatabaseMissing('registros_auditoria', [
            'accion' => 'equipo.estado_cambiado',
            'entidad_id' => $equipo->id,
        ]);
    }

    public function test_ca070_el_mensaje_explica_el_motivo_del_rechazo(): void
    {
        $equipo = Equipo::factory()->danado()->create();

        $this->actingAs($this->administrador())
            ->patchJson("/api/v1/equipos/{$equipo->id}/estado", ['estado' => 'disponible'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'No se puede cambiar el estado del equipo de «Dañado» a «Disponible».');
    }

    public static function destinosNoPermitidosPorLaApi(): array
    {
        return [
            'alquilado' => ['alquilado'],
            'dañado' => ['danado'],
            'estado desconocido' => ['roto'],
        ];
    }

    #[DataProvider('destinosNoPermitidosPorLaApi')]
    public function test_ca070_la_api_no_permite_pedir_estados_que_solo_establecen_los_flujos(string $destino): void
    {
        $equipo = Equipo::factory()->create();

        $this->actingAs($this->administrador())
            ->patchJson("/api/v1/equipos/{$equipo->id}/estado", ['estado' => $destino])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['estado']);

        $this->assertSame('disponible', $equipo->fresh()->estado->value);
    }

    public function test_ca064_la_desactivacion_exitosa_pasa_a_inactivo_y_conserva_todo_el_historial(): void
    {
        $this->fijarHoy('2026-11-12');
        $administracion = $this->administrador();
        $equipo = $this->app->make(ServicioEquipo::class)->crear($this->datosEquipo(), $administracion);

        $this->actingAs($administracion)
            ->patchJson("/api/v1/equipos/{$equipo->id}/estado", ['estado' => 'inactivo', 'motivo' => 'Fuera de servicio definitivo'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'inactivo')
            ->assertJsonPath('data.etiqueta_estado', 'Inactivo');

        $this->assertDatabaseHas('equipos', ['id' => $equipo->id, 'estado' => 'inactivo']);
        $this->assertSame(2, HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->count());
    }

    public function test_ca064_las_reservas_terminadas_liberadas_o_de_mantenimiento_no_impiden_desactivar(): void
    {
        $this->fijarHoy('2026-11-12');

        $terminada = Equipo::factory()->create();
        $this->bloquear($terminada, '2026-10-01', '2026-10-05');
        $liberada = Equipo::factory()->create();
        $this->bloquear($liberada, '2026-11-10', '2026-11-15', 'reserva', liberado: true);
        $mantenimiento = Equipo::factory()->create();
        $this->bloquear($mantenimiento, '2026-11-10', '2026-11-15', 'mantenimiento');

        foreach ([$terminada, $liberada, $mantenimiento] as $equipo) {
            $this->actingAs($this->administrador())
                ->patchJson("/api/v1/equipos/{$equipo->id}/estado", ['estado' => 'inactivo', 'motivo' => 'Baja del inventario'])
                ->assertOk()
                ->assertJsonPath('data.estado', 'inactivo');
        }
    }

    public function test_ca065_con_compromisos_vigentes_se_rechaza_y_se_listan_los_compromisos(): void
    {
        $this->fijarHoy('2026-11-12');
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'reserva');
        $this->bloquear($equipo, '2026-12-01', null, 'alquiler');

        $this->actingAs($this->administrador())
            ->patchJson("/api/v1/equipos/{$equipo->id}/estado", ['estado' => 'inactivo', 'motivo' => 'Baja del inventario'])
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'EQUIPO_TIENE_COMPROMISOS')
            ->assertJsonCount(2, 'compromisos')
            ->assertJsonPath('compromisos.0.tipo', 'reserva')
            ->assertJsonPath('compromisos.0.desde', '2026-11-10')
            ->assertJsonPath('compromisos.0.hasta', '2026-11-15')
            ->assertJsonPath('compromisos.1.tipo', 'alquiler')
            ->assertJsonPath('compromisos.1.hasta', null);

        $this->assertSame('disponible', $equipo->fresh()->estado->value);
        $this->assertSame(0, HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->count());
    }

    public function test_ca065_una_reserva_futura_tambien_impide_desactivar(): void
    {
        $this->fijarHoy('2026-11-12');
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-12-20', '2026-12-25', 'reserva');

        $this->actingAs($this->administrador())
            ->patchJson("/api/v1/equipos/{$equipo->id}/estado", ['estado' => 'inactivo', 'motivo' => 'Baja del inventario'])
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'EQUIPO_TIENE_COMPROMISOS');
    }

    public function test_ca065_solo_el_administrador_puede_cambiar_el_estado(): void
    {
        $equipo = Equipo::factory()->create();
        $datos = ['estado' => 'inactivo', 'motivo' => 'Baja del inventario'];

        $this->actingAs($this->encargado())->patchJson("/api/v1/equipos/{$equipo->id}/estado", $datos)->assertForbidden();
        $this->actingAs($this->tecnico())->patchJson("/api/v1/equipos/{$equipo->id}/estado", $datos)->assertForbidden();

        $this->assertSame('disponible', $equipo->fresh()->estado->value);
    }

    public function test_ca066_la_reactivacion_pasa_a_disponible_y_queda_en_el_historial_de_estados(): void
    {
        $administracion = $this->administrador();
        $equipo = Equipo::factory()->inactivo()->create();

        $this->actingAs($administracion)
            ->patchJson("/api/v1/equipos/{$equipo->id}/estado", ['estado' => 'disponible'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'disponible');

        $registro = HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->sole();

        $this->assertSame('inactivo', $registro->estado_anterior->value);
        $this->assertSame('disponible', $registro->estado_nuevo->value);
        $this->assertSame($administracion->id, $registro->cambiado_por);
    }

    public function test_ca076_pasar_a_mantenimiento_o_inactivo_sin_motivo_se_rechaza_y_pide_el_motivo(): void
    {
        $administracion = $this->administrador();

        foreach (['mantenimiento', 'inactivo'] as $destino) {
            $equipo = Equipo::factory()->create();

            $this->actingAs($administracion)
                ->patchJson("/api/v1/equipos/{$equipo->id}/estado", ['estado' => $destino])
                ->assertStatus(422)
                ->assertJsonPath('errors.motivo.0', 'Debe indicar el motivo del cambio de estado.');

            $this->assertSame('disponible', $equipo->fresh()->estado->value);
            $this->assertSame(0, HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->count());
        }
    }

    public function test_ca076_un_motivo_formado_solo_por_espacios_tambien_se_rechaza(): void
    {
        $equipo = Equipo::factory()->create();

        $this->actingAs($this->administrador())
            ->patchJson("/api/v1/equipos/{$equipo->id}/estado", ['estado' => 'mantenimiento', 'motivo' => '     '])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['motivo']);

        $this->assertSame('disponible', $equipo->fresh()->estado->value);
    }

    public function test_ca076_el_motivo_no_es_obligatorio_para_volver_a_disponible(): void
    {
        $equipo = Equipo::factory()->enMantenimiento()->create();

        $this->actingAs($this->administrador())
            ->patchJson("/api/v1/equipos/{$equipo->id}/estado", ['estado' => 'disponible'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'disponible');
    }

    public function test_ca076_un_motivo_demasiado_largo_se_rechaza(): void
    {
        $equipo = Equipo::factory()->create();

        $this->actingAs($this->administrador())
            ->patchJson("/api/v1/equipos/{$equipo->id}/estado", ['estado' => 'mantenimiento', 'motivo' => str_repeat('m', 501)])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['motivo']);
    }
}
