<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\DisponibilidadController;
use App\Models\Equipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConEquipos;
use Tests\TestCase;

#[CoversClass(DisponibilidadController::class)]
class DisponibilidadControllerCalendarioTest extends TestCase
{
    use InteractuaConEquipos;
    use RefreshDatabase;

    private function calendario(Equipo $equipo, string $mes)
    {
        return $this->actingAs($this->encargado())->getJson("/api/v1/equipos/{$equipo->id}/calendario?mes={$mes}");
    }

    public function test_ca085_el_calendario_mensual_diferencia_reserva_alquiler_y_mantenimiento(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-03', '2026-11-05', 'reserva');
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'alquiler');
        $this->bloquear($equipo, '2026-11-20', '2026-11-22', 'mantenimiento');

        $this->calendario($equipo, '2026-11')
            ->assertOk()
            ->assertJsonPath('data.mes', '2026-11')
            ->assertJsonCount(3, 'data.bloqueos')
            ->assertJsonPath('data.bloqueos.0.tipo', 'reserva')
            ->assertJsonPath('data.bloqueos.0.etiqueta', 'Reservado')
            ->assertJsonPath('data.bloqueos.0.inicio', '2026-11-03')
            ->assertJsonPath('data.bloqueos.0.fin', '2026-11-05')
            ->assertJsonPath('data.bloqueos.1.tipo', 'alquiler')
            ->assertJsonPath('data.bloqueos.2.tipo', 'mantenimiento');
    }

    public function test_ca085_los_bloques_sin_fecha_de_fin_llegan_hasta_el_final_del_mes_y_los_liberados_no_aparecen(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-20', null, 'mantenimiento');
        $this->bloquear($equipo, '2026-11-04', '2026-11-06', 'reserva', liberado: true);

        $this->calendario($equipo, '2026-11')
            ->assertOk()
            ->assertJsonCount(1, 'data.bloqueos')
            ->assertJsonPath('data.bloqueos.0.fin', '2026-11-30')
            ->assertJsonPath('data.bloqueos.0.sin_fecha_fin', true);
    }

    public function test_ca085_los_roles_internos_consultan_el_calendario_y_el_asistente_no(): void
    {
        $equipo = Equipo::factory()->create();

        foreach ([$this->administrador(), $this->encargado(), $this->tecnico()] as $usuario) {
            $this->actingAs($usuario)->getJson("/api/v1/equipos/{$equipo->id}/calendario?mes=2026-11")->assertOk();
        }

        $this->actingAs($this->asistente())
            ->getJson("/api/v1/equipos/{$equipo->id}/calendario?mes=2026-11")
            ->assertForbidden();
    }

    public function test_ca086_se_cargan_solo_los_datos_del_mes_mostrado_recortados_a_ese_mes(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-10-01', '2026-10-10', 'reserva');
        $this->bloquear($equipo, '2026-10-28', '2026-11-03', 'alquiler');
        $this->bloquear($equipo, '2026-11-28', '2026-12-05', 'reserva');
        $this->bloquear($equipo, '2026-12-10', '2026-12-12', 'mantenimiento');

        $noviembre = $this->calendario($equipo, '2026-11')->assertOk()->assertJsonCount(2, 'data.bloqueos');

        $this->assertSame(['2026-11-01', '2026-11-03'], [$noviembre->json('data.bloqueos.0.inicio'), $noviembre->json('data.bloqueos.0.fin')]);
        $this->assertSame(['2026-11-28', '2026-11-30'], [$noviembre->json('data.bloqueos.1.inicio'), $noviembre->json('data.bloqueos.1.fin')]);
    }

    public function test_ca086_al_cambiar_de_mes_se_devuelven_los_bloques_de_ese_mes(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-28', '2026-12-05', 'reserva');
        $this->bloquear($equipo, '2026-12-10', '2026-12-12', 'mantenimiento');

        $diciembre = $this->calendario($equipo, '2026-12')->assertOk()->assertJsonCount(2, 'data.bloqueos');

        $this->assertSame(['2026-12-01', '2026-12-05'], [$diciembre->json('data.bloqueos.0.inicio'), $diciembre->json('data.bloqueos.0.fin')]);
        $this->assertSame('mantenimiento', $diciembre->json('data.bloqueos.1.tipo'));

        $this->calendario($equipo, '2027-01')->assertOk()->assertJsonCount(0, 'data.bloqueos');
    }

    public function test_ca086_un_mes_invalido_o_ausente_se_rechaza(): void
    {
        $equipo = Equipo::factory()->create();
        $administracion = $this->administrador();

        $this->actingAs($administracion)->getJson("/api/v1/equipos/{$equipo->id}/calendario")
            ->assertStatus(422)->assertJsonValidationErrors(['mes']);

        foreach (['2026-13', 'noviembre', '2026-1', '2026-11-05'] as $mes) {
            $this->actingAs($administracion)->getJson("/api/v1/equipos/{$equipo->id}/calendario?mes={$mes}")
                ->assertStatus(422)->assertJsonValidationErrors(['mes']);
        }
    }
}
