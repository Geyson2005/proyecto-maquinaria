<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\EquipmentController;
use App\Models\AuditLog;
use App\Models\Equipment;
use App\Models\EquipmentStatusHistory;
use App\Services\Equipment\EquipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractsWithEquipment;
use Tests\TestCase;


#[CoversClass(EquipmentController::class)]
class EquipmentControllerEstadoTest extends TestCase
{
    use InteractsWithEquipment;
    use RefreshDatabase;

    
    public static function transicionesValidas(): array
    {
        return [
            'disponible a mantenimiento' => ['available', 'maintenance'],
            'disponible a inactivo' => ['available', 'inactive'],
            'mantenimiento a disponible' => ['maintenance', 'available'],
            'mantenimiento a inactivo' => ['maintenance', 'inactive'],
            'dañado a inactivo' => ['damaged', 'inactive'],
            'inactivo a disponible' => ['inactive', 'available'],
        ];
    }

    #[DataProvider('transicionesValidas')]
    public function test_ca069_una_transicion_valida_cambia_el_estado_y_queda_registrada(string $inicial, string $destino): void
    {
        $equipo = Equipment::factory()->create(['status' => $inicial]);

        $this->actingAs($this->admin())
            ->patchJson("/api/v1/equipment/{$equipo->id}/status", ['status' => $destino, 'reason' => 'Motivo de prueba'])
            ->assertOk()
            ->assertJsonPath('data.status', $destino);

        $registro = EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->sole();

        $this->assertSame($inicial, $registro->from_status->value);
        $this->assertSame($destino, $registro->to_status->value);
        $this->assertDatabaseHas('audit_logs', ['action' => 'equipment.status_changed', 'entity_id' => $equipo->id]);
    }

  
    public static function transicionesInvalidas(): array
    {
        return [
            'dañado a disponible sin mantenimiento' => ['damaged', 'available'],
            'dañado a mantenimiento (lo hace el flujo de mantenimiento)' => ['damaged', 'maintenance'],
            'alquilado a inactivo' => ['rented', 'inactive'],
            'alquilado a disponible (lo hace la devolución)' => ['rented', 'available'],
            'alquilado a mantenimiento (lo hace la devolución)' => ['rented', 'maintenance'],
            'disponible a disponible' => ['available', 'available'],
            'inactivo a mantenimiento' => ['inactive', 'maintenance'],
            'inactivo a inactivo' => ['inactive', 'inactive'],
            'mantenimiento a mantenimiento' => ['maintenance', 'maintenance'],
        ];
    }

    #[DataProvider('transicionesInvalidas')]
    public function test_ca070_una_transicion_invalida_responde_422_y_el_estado_no_cambia(string $inicial, string $destino): void
    {
        $equipo = Equipment::factory()->create(['status' => $inicial]);

        $this->actingAs($this->admin())
            ->patchJson("/api/v1/equipment/{$equipo->id}/status", ['status' => $destino, 'reason' => 'Motivo de prueba'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'INVALID_STATE_TRANSITION');

        $this->assertSame($inicial, $equipo->fresh()->status->value);
        $this->assertSame(0, EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->count());
        $this->assertDatabaseMissing('audit_logs', ['action' => 'equipment.status_changed']);
    }

    public function test_ca070_rechaza_el_cambio_de_danado_a_disponible(): void
{
    $equipo = Equipment::factory()->damaged()->create([
        'code' => 'PAL-001',
        'name' => 'Pala mecánica',
    ]);

    $this->actingAs($this->admin())
        ->patchJson("/api/v1/equipment/{$equipo->id}/status", [
            'status' => 'available',
        ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'INVALID_STATE_TRANSITION')
        ->assertJsonPath('message', 'No se puede cambiar el estado del equipo de Dañado a Disponible.');

    $this->assertSame('damaged', $equipo->fresh()->status->value);
    $this->assertSame(0, EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->count());
    $this->assertDatabaseMissing('audit_logs', [
        'action' => 'equipment.status_changed',
        'entity_id' => $equipo->id,
    ]);
}

    public function test_ca070_el_mensaje_explica_el_motivo_del_rechazo(): void
    {
        $equipo = Equipment::factory()->damaged()->create();

        $this->actingAs($this->admin())
            ->patchJson("/api/v1/equipment/{$equipo->id}/status", ['status' => 'available'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'No se puede cambiar el estado del equipo de «Dañado» a «Disponible».');
    }

    
    public static function destinosNoPermitidosPorLaApi(): array
    {
        return [
            'alquilado' => ['rented'],
            'dañado' => ['damaged'],
            'estado desconocido' => ['roto'],
        ];
    }

    #[DataProvider('destinosNoPermitidosPorLaApi')]
    public function test_ca070_la_api_no_permite_pedir_estados_que_solo_establecen_los_flujos(string $destino): void
    {
        $equipo = Equipment::factory()->create();

        $this->actingAs($this->admin())
            ->patchJson("/api/v1/equipment/{$equipo->id}/status", ['status' => $destino])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->assertSame('available', $equipo->fresh()->status->value);
    }

    public function test_ca064_la_desactivacion_exitosa_pasa_a_inactivo_y_conserva_todo_el_historial(): void
    {
        $this->fijarHoy('2026-11-12');
        $admin = $this->admin();
        $equipo = $this->app->make(EquipmentService::class)->create($this->datosEquipo(), $admin);

        $this->actingAs($admin)
            ->patchJson("/api/v1/equipment/{$equipo->id}/status", ['status' => 'inactive', 'reason' => 'Fuera de servicio definitivo'])
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive')
            ->assertJsonPath('data.status_label', 'Inactivo');

        $this->assertDatabaseHas('equipment', ['id' => $equipo->id, 'status' => 'inactive']);
        $this->assertSame(2, EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->count());
    }

    public function test_ca064_las_reservas_terminadas_liberadas_o_de_mantenimiento_no_impiden_desactivar(): void
    {
        $this->fijarHoy('2026-11-12');

        $terminada = Equipment::factory()->create();
        $this->bloquear($terminada, '2026-10-01', '2026-10-05');
        $liberada = Equipment::factory()->create();
        $this->bloquear($liberada, '2026-11-10', '2026-11-15', 'reserva', liberado: true);
        $mantenimiento = Equipment::factory()->create();
        $this->bloquear($mantenimiento, '2026-11-10', '2026-11-15', 'mantenimiento');

        foreach ([$terminada, $liberada, $mantenimiento] as $equipo) {
            $this->actingAs($this->admin())
                ->patchJson("/api/v1/equipment/{$equipo->id}/status", ['status' => 'inactive', 'reason' => 'Baja del inventario'])
                ->assertOk()
                ->assertJsonPath('data.status', 'inactive');
        }
    }

    public function test_ca065_con_compromisos_vigentes_se_rechaza_y_se_listan_los_compromisos(): void
    {
        $this->fijarHoy('2026-11-12');
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'reserva');
        $this->bloquear($equipo, '2026-12-01', null, 'alquiler');

        $this->actingAs($this->admin())
            ->patchJson("/api/v1/equipment/{$equipo->id}/status", ['status' => 'inactive', 'reason' => 'Baja del inventario'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'EQUIPMENT_HAS_COMMITMENTS')
            ->assertJsonCount(2, 'commitments')
            ->assertJsonPath('commitments.0.type', 'reservation')
            ->assertJsonPath('commitments.0.from', '2026-11-10')
            ->assertJsonPath('commitments.0.to', '2026-11-15')
            ->assertJsonPath('commitments.1.type', 'rental')
            ->assertJsonPath('commitments.1.to', null);

        $this->assertSame('available', $equipo->fresh()->status->value);
        $this->assertSame(0, EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->count());
    }


    public function test_ca065_una_reserva_futura_tambien_impide_desactivar(): void
    {
        $this->fijarHoy('2026-11-12');
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-12-20', '2026-12-25', 'reserva');

        $this->actingAs($this->admin())
            ->patchJson("/api/v1/equipment/{$equipo->id}/status", ['status' => 'inactive', 'reason' => 'Baja del inventario'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'EQUIPMENT_HAS_COMMITMENTS');
    }

    public function test_ca065_solo_el_administrador_puede_cambiar_el_estado(): void
    {
        $equipo = Equipment::factory()->create();
        $datos = ['status' => 'inactive', 'reason' => 'Baja del inventario'];

        $this->actingAs($this->encargado())->patchJson("/api/v1/equipment/{$equipo->id}/status", $datos)->assertForbidden();
        $this->actingAs($this->tecnico())->patchJson("/api/v1/equipment/{$equipo->id}/status", $datos)->assertForbidden();

        $this->assertSame('available', $equipo->fresh()->status->value);
    }

    public function test_ca066_la_reactivacion_pasa_a_disponible_y_queda_en_el_historial_de_estados(): void
    {
        $admin = $this->admin();
        $equipo = Equipment::factory()->inactive()->create();

        $this->actingAs($admin)
            ->patchJson("/api/v1/equipment/{$equipo->id}/status", ['status' => 'available'])
            ->assertOk()
            ->assertJsonPath('data.status', 'available');

        $registro = EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->sole();

        $this->assertSame('inactive', $registro->from_status->value);
        $this->assertSame('available', $registro->to_status->value);
        $this->assertSame($admin->id, $registro->changed_by);
    }

    public function test_ca076_pasar_a_mantenimiento_o_inactivo_sin_motivo_se_rechaza_y_pide_el_motivo(): void
    {
        $admin = $this->admin();

        foreach (['maintenance', 'inactive'] as $destino) {
            $equipo = Equipment::factory()->create();

            $this->actingAs($admin)
                ->patchJson("/api/v1/equipment/{$equipo->id}/status", ['status' => $destino])
                ->assertStatus(422)
                ->assertJsonPath('errors.reason.0', 'Debe indicar el motivo del cambio de estado.');

            $this->assertSame('available', $equipo->fresh()->status->value);
            $this->assertSame(0, EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->count());
        }
    }

    public function test_ca076_un_motivo_formado_solo_por_espacios_tambien_se_rechaza(): void
    {
        $equipo = Equipment::factory()->create();

        $this->actingAs($this->admin())
            ->patchJson("/api/v1/equipment/{$equipo->id}/status", ['status' => 'maintenance', 'reason' => '     '])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['reason']);

        $this->assertSame('available', $equipo->fresh()->status->value);
    }

    public function test_ca076_el_motivo_no_es_obligatorio_para_volver_a_disponible(): void
    {
        $equipo = Equipment::factory()->inMaintenance()->create();

        $this->actingAs($this->admin())
            ->patchJson("/api/v1/equipment/{$equipo->id}/status", ['status' => 'available'])
            ->assertOk()
            ->assertJsonPath('data.status', 'available');
    }

    public function test_ca076_un_motivo_demasiado_largo_se_rechaza(): void
    {
        $equipo = Equipment::factory()->create();

        $this->actingAs($this->admin())
            ->patchJson("/api/v1/equipment/{$equipo->id}/status", ['status' => 'maintenance', 'reason' => str_repeat('m', 501)])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['reason']);
    }
}