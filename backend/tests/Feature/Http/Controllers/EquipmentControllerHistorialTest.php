<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\EquipmentStatus;
use App\Http\Controllers\Api\V1\EquipmentController;
use App\Models\Equipment;
use App\Services\Equipment\EquipmentService;
use App\Services\Equipment\EquipmentStateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractsWithEquipment;
use Tests\TestCase;


#[CoversClass(EquipmentController::class)]
class EquipmentControllerHistorialTest extends TestCase
{
    use InteractsWithEquipment;
    use RefreshDatabase;

  
    private function equipoConMovimientos(): Equipment
    {
        $admin = $this->admin();

        $this->fijarHoy('2026-11-05');
        $equipo = $this->app->make(EquipmentService::class)->create($this->datosEquipo(), $admin);
        $estados = $this->app->make(EquipmentStateService::class);

        $this->fijarHoy('2026-11-10');
        $estados->transition($equipo, EquipmentStatus::Maintenance, 'Cambio de aceite', $admin);

        $this->fijarHoy('2026-11-12');
        $estados->transition($equipo, EquipmentStatus::Available, null, $admin);

        $this->fijarHoy('2026-11-15');
        $estados->transition($equipo, EquipmentStatus::Inactive, 'Baja del inventario', $admin);

        return $equipo;
    }

    public function test_ca087_el_historial_se_muestra_del_mas_reciente_al_mas_antiguo_y_paginado(): void
    {
        $equipo = $this->equipoConMovimientos();
        $encargado = $this->encargado();

        $this->actingAs($encargado)
            ->getJson("/api/v1/equipment/{$equipo->id}/history?per_page=2")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.to_status', 'inactive')
            ->assertJsonPath('data.1.to_status', 'available');

        $this->actingAs($encargado)
            ->getJson("/api/v1/equipment/{$equipo->id}/history?per_page=2&page=2")
            ->assertOk()
            ->assertJsonPath('data.0.to_status', 'maintenance')
            ->assertJsonPath('data.1.from_status', null);
    }

    public function test_ca087_cada_evento_sigue_el_contrato_tipo_fecha_titulo_detalle_y_actor(): void
    {
        $equipo = $this->equipoConMovimientos();

        $this->actingAs($this->tecnico())
            ->getJson("/api/v1/equipment/{$equipo->id}/history")
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'type', 'occurred_at', 'title', 'detail', 'actor' => ['id', 'name']]]])
            ->assertJsonPath('data.0.type', 'status_change')
            ->assertJsonPath('data.0.title', 'Cambio de estado: Disponible → Inactivo')
            ->assertJsonPath('data.0.detail', 'Baja del inventario')
            ->assertJsonPath('data.3.title', 'Estado inicial: Disponible');
    }

    public function test_ca087_los_roles_internos_consultan_el_historial_y_el_asistente_no(): void
    {
        $equipo = Equipment::factory()->create();

        foreach ([$this->admin(), $this->encargado(), $this->tecnico()] as $usuario) {
            $this->actingAs($usuario)->getJson("/api/v1/equipment/{$equipo->id}/history")->assertOk();
        }

        $this->actingAs($this->asistente())->getJson("/api/v1/equipment/{$equipo->id}/history")->assertForbidden();
    }

    public function test_ca088_un_equipo_sin_movimientos_devuelve_una_lista_vacia(): void
    {
        $equipo = Equipment::factory()->create();

        $this->actingAs($this->encargado())
            ->getJson("/api/v1/equipment/{$equipo->id}/history")
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0);
    }

    public function test_ca089_un_equipo_inactivo_conserva_su_historial_completo_y_sigue_consultable(): void
    {
        $equipo = $this->equipoConMovimientos();

        $this->actingAs($this->encargado())
            ->getJson("/api/v1/equipment/{$equipo->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive');

        $this->actingAs($this->encargado())
            ->getJson("/api/v1/equipment/{$equipo->id}/history")
            ->assertOk()
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('data.0.to_status', 'inactive');
    }

    public function test_ca089_al_reactivar_el_equipo_el_historial_anterior_se_conserva_y_suma_el_nuevo_movimiento(): void
    {
        $equipo = $this->equipoConMovimientos();
        $admin = $this->admin();

        $this->actingAs($admin)->patchJson("/api/v1/equipment/{$equipo->id}/status", ['status' => 'available'])->assertOk();

        $this->actingAs($admin)
            ->getJson("/api/v1/equipment/{$equipo->id}/history")
            ->assertOk()
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('data.0.from_status', 'inactive')
            ->assertJsonPath('data.0.to_status', 'available');
    }

    public function test_ca090_el_filtro_por_tipo_de_movimiento_solo_muestra_los_de_ese_tipo(): void
    {
        $equipo = $this->equipoConMovimientos();
        $admin = $this->admin();

        $this->actingAs($admin)->getJson("/api/v1/equipment/{$equipo->id}/history?type=status_change")
            ->assertOk()->assertJsonPath('meta.total', 4);

        foreach (['reservation', 'rental', 'return', 'maintenance'] as $tipo) {
            $this->actingAs($admin)->getJson("/api/v1/equipment/{$equipo->id}/history?type={$tipo}")
                ->assertOk()->assertJsonPath('meta.total', 0);
        }
    }

    public function test_ca090_el_filtro_por_rango_de_fechas_solo_muestra_los_movimientos_de_esos_dias(): void
    {
        $equipo = $this->equipoConMovimientos();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->getJson("/api/v1/equipment/{$equipo->id}/history?from=2026-11-10&to=2026-11-10")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.to_status', 'maintenance');

        $this->actingAs($admin)
            ->getJson("/api/v1/equipment/{$equipo->id}/history?from=2026-11-10&to=2026-11-12")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($admin)
            ->getJson("/api/v1/equipment/{$equipo->id}/history?from=2026-11-13")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.to_status', 'inactive');

        $this->actingAs($admin)
            ->getJson("/api/v1/equipment/{$equipo->id}/history?to=2026-11-07")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Estado inicial: Disponible');
    }

    public function test_ca090_los_filtros_invalidos_se_rechazan(): void
    {
        $equipo = Equipment::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->getJson("/api/v1/equipment/{$equipo->id}/history?type=compra")
            ->assertStatus(422)->assertJsonValidationErrors(['type']);

        $this->actingAs($admin)->getJson("/api/v1/equipment/{$equipo->id}/history?from=2026-11-10&to=2026-11-01")
            ->assertStatus(422)->assertJsonValidationErrors(['to']);

        $this->actingAs($admin)->getJson("/api/v1/equipment/{$equipo->id}/history?from=10-11-2026")
            ->assertStatus(422)->assertJsonValidationErrors(['from']);
    }
}