<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\AvailabilityController;
use App\Models\Equipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractsWithEquipment;
use Tests\TestCase;


#[CoversClass(AvailabilityController::class)]
class AvailabilityControllerCalendarioTest extends TestCase
{
    use InteractsWithEquipment;
    use RefreshDatabase;

    private function calendario(Equipment $equipo, string $mes)
    {
        return $this->actingAs($this->encargado())->getJson("/api/v1/equipment/{$equipo->id}/calendar?month={$mes}");
    }

    public function test_ca085_el_calendario_mensual_diferencia_reserva_alquiler_y_mantenimiento(): void
    {
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-11-03', '2026-11-05', 'reserva');
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'alquiler');
        $this->bloquear($equipo, '2026-11-20', '2026-11-22', 'mantenimiento');

        $this->calendario($equipo, '2026-11')
            ->assertOk()
            ->assertJsonPath('data.month', '2026-11')
            ->assertJsonCount(3, 'data.blocks')
            ->assertJsonPath('data.blocks.0.type', 'reservation')
            ->assertJsonPath('data.blocks.0.label', 'Reservado')
            ->assertJsonPath('data.blocks.0.start', '2026-11-03')
            ->assertJsonPath('data.blocks.0.end', '2026-11-05')
            ->assertJsonPath('data.blocks.1.type', 'rental')
            ->assertJsonPath('data.blocks.2.type', 'maintenance');
    }

    public function test_ca085_los_bloques_sin_fecha_de_fin_llegan_hasta_el_final_del_mes_y_los_liberados_no_aparecen(): void
    {
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-11-20', null, 'mantenimiento');
        $this->bloquear($equipo, '2026-11-04', '2026-11-06', 'reserva', liberado: true);

        $this->calendario($equipo, '2026-11')
            ->assertOk()
            ->assertJsonCount(1, 'data.blocks')
            ->assertJsonPath('data.blocks.0.end', '2026-11-30')
            ->assertJsonPath('data.blocks.0.open_ended', true);
    }

    public function test_ca085_los_roles_internos_consultan_el_calendario_y_el_asistente_no(): void
    {
        $equipo = Equipment::factory()->create();

        foreach ([$this->admin(), $this->encargado(), $this->tecnico()] as $usuario) {
            $this->actingAs($usuario)->getJson("/api/v1/equipment/{$equipo->id}/calendar?month=2026-11")->assertOk();
        }

        $this->actingAs($this->asistente())
            ->getJson("/api/v1/equipment/{$equipo->id}/calendar?month=2026-11")
            ->assertForbidden();
    }

    public function test_ca086_se_cargan_solo_los_datos_del_mes_mostrado_recortados_a_ese_mes(): void
    {
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-10-01', '2026-10-10', 'reserva');
        $this->bloquear($equipo, '2026-10-28', '2026-11-03', 'alquiler');
        $this->bloquear($equipo, '2026-11-28', '2026-12-05', 'reserva');
        $this->bloquear($equipo, '2026-12-10', '2026-12-12', 'mantenimiento');

        $noviembre = $this->calendario($equipo, '2026-11')->assertOk()->assertJsonCount(2, 'data.blocks');

        $this->assertSame(['2026-11-01', '2026-11-03'], [$noviembre->json('data.blocks.0.start'), $noviembre->json('data.blocks.0.end')]);
        $this->assertSame(['2026-11-28', '2026-11-30'], [$noviembre->json('data.blocks.1.start'), $noviembre->json('data.blocks.1.end')]);
    }

    public function test_ca086_al_cambiar_de_mes_se_devuelven_los_bloques_de_ese_mes(): void
    {
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-11-28', '2026-12-05', 'reserva');
        $this->bloquear($equipo, '2026-12-10', '2026-12-12', 'mantenimiento');

        $diciembre = $this->calendario($equipo, '2026-12')->assertOk()->assertJsonCount(2, 'data.blocks');

        $this->assertSame(['2026-12-01', '2026-12-05'], [$diciembre->json('data.blocks.0.start'), $diciembre->json('data.blocks.0.end')]);
        $this->assertSame('maintenance', $diciembre->json('data.blocks.1.type'));

        $this->calendario($equipo, '2027-01')->assertOk()->assertJsonCount(0, 'data.blocks');
    }

    public function test_ca086_un_mes_invalido_o_ausente_se_rechaza(): void
    {
        $equipo = Equipment::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->getJson("/api/v1/equipment/{$equipo->id}/calendar")
            ->assertStatus(422)->assertJsonValidationErrors(['month']);

        foreach (['2026-13', 'noviembre', '2026-1', '2026-11-05'] as $mes) {
            $this->actingAs($admin)->getJson("/api/v1/equipment/{$equipo->id}/calendar?month={$mes}")
                ->assertStatus(422)->assertJsonValidationErrors(['month']);
        }
    }
}