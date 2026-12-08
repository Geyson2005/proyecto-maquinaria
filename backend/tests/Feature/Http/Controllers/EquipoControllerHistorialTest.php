<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\EstadoEquipo;
use App\Http\Controllers\Api\V1\EquipoController;
use App\Models\Equipo;
use App\Services\Equipment\ServicioEquipo;
use App\Services\Equipment\ServicioEquipoEstado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConEquipos;
use Tests\TestCase;

#[CoversClass(EquipoController::class)]
class EquipoControllerHistorialTest extends TestCase
{
    use InteractuaConEquipos;
    use RefreshDatabase;

    private function equipoConMovimientos(): Equipo
    {
        $administracion = $this->administrador();

        $this->fijarHoy('2026-11-05');
        $equipo = $this->app->make(ServicioEquipo::class)->crear($this->datosEquipo(), $administracion);
        $estados = $this->app->make(ServicioEquipoEstado::class);

        $this->fijarHoy('2026-11-10');
        $estados->cambiarEstado($equipo, EstadoEquipo::Mantenimiento, 'Cambio de aceite', $administracion);

        $this->fijarHoy('2026-11-12');
        $estados->cambiarEstado($equipo, EstadoEquipo::Disponible, null, $administracion);

        $this->fijarHoy('2026-11-15');
        $estados->cambiarEstado($equipo, EstadoEquipo::Inactivo, 'Baja del inventario', $administracion);

        return $equipo;
    }

    public function test_ca087_el_historial_se_muestra_del_mas_reciente_al_mas_antiguo_y_paginado(): void
    {
        $equipo = $this->equipoConMovimientos();
        $encargado = $this->encargado();

        $this->actingAs($encargado)
            ->getJson("/api/v1/equipos/{$equipo->id}/historial?per_page=2")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.estado_nuevo', 'inactivo')
            ->assertJsonPath('data.1.estado_nuevo', 'disponible');

        $this->actingAs($encargado)
            ->getJson("/api/v1/equipos/{$equipo->id}/historial?per_page=2&page=2")
            ->assertOk()
            ->assertJsonPath('data.0.estado_nuevo', 'mantenimiento')
            ->assertJsonPath('data.1.estado_anterior', null);
    }

    public function test_ca087_cada_evento_sigue_el_contrato_tipo_fecha_titulo_detalle_y_actor(): void
    {
        $equipo = $this->equipoConMovimientos();

        $this->actingAs($this->tecnico())
            ->getJson("/api/v1/equipos/{$equipo->id}/historial")
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'tipo', 'ocurrido_en', 'titulo', 'detalle', 'actor' => ['id', 'nombre']]]])
            ->assertJsonPath('data.0.tipo', 'cambio_estado')
            ->assertJsonPath('data.0.titulo', 'Cambio de estado: Disponible → Inactivo')
            ->assertJsonPath('data.0.detalle', 'Baja del inventario')
            ->assertJsonPath('data.3.titulo', 'Estado inicial: Disponible');
    }

    public function test_ca087_los_roles_internos_consultan_el_historial_y_el_asistente_no(): void
    {
        $equipo = Equipo::factory()->create();

        foreach ([$this->administrador(), $this->encargado(), $this->tecnico()] as $usuario) {
            $this->actingAs($usuario)->getJson("/api/v1/equipos/{$equipo->id}/historial")->assertOk();
        }

        $this->actingAs($this->asistente())->getJson("/api/v1/equipos/{$equipo->id}/historial")->assertForbidden();
    }

    public function test_ca088_un_equipo_sin_movimientos_devuelve_una_lista_vacia(): void
    {
        $equipo = Equipo::factory()->create();

        $this->actingAs($this->encargado())
            ->getJson("/api/v1/equipos/{$equipo->id}/historial")
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0);
    }

    public function test_ca089_un_equipo_inactivo_conserva_su_historial_completo_y_sigue_consultable(): void
    {
        $equipo = $this->equipoConMovimientos();

        $this->actingAs($this->encargado())
            ->getJson("/api/v1/equipos/{$equipo->id}")
            ->assertOk()
            ->assertJsonPath('data.estado', 'inactivo');

        $this->actingAs($this->encargado())
            ->getJson("/api/v1/equipos/{$equipo->id}/historial")
            ->assertOk()
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('data.0.estado_nuevo', 'inactivo');
    }

    public function test_ca089_al_reactivar_el_equipo_el_historial_anterior_se_conserva_y_suma_el_nuevo_movimiento(): void
    {
        $equipo = $this->equipoConMovimientos();
        $administracion = $this->administrador();

        $this->actingAs($administracion)->patchJson("/api/v1/equipos/{$equipo->id}/estado", ['estado' => 'disponible'])->assertOk();

        $this->actingAs($administracion)
            ->getJson("/api/v1/equipos/{$equipo->id}/historial")
            ->assertOk()
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('data.0.estado_anterior', 'inactivo')
            ->assertJsonPath('data.0.estado_nuevo', 'disponible');
    }

    public function test_ca090_el_filtro_por_tipo_de_movimiento_solo_muestra_los_de_ese_tipo(): void
    {
        $equipo = $this->equipoConMovimientos();
        $administracion = $this->administrador();

        $this->actingAs($administracion)->getJson("/api/v1/equipos/{$equipo->id}/historial?tipo=cambio_estado")
            ->assertOk()->assertJsonPath('meta.total', 4);

        foreach (['reserva', 'alquiler', 'devolucion', 'mantenimiento'] as $tipo) {
            $this->actingAs($administracion)->getJson("/api/v1/equipos/{$equipo->id}/historial?tipo={$tipo}")
                ->assertOk()->assertJsonPath('meta.total', 0);
        }
    }

    public function test_ca090_el_filtro_por_rango_de_fechas_solo_muestra_los_movimientos_de_esos_dias(): void
    {
        $equipo = $this->equipoConMovimientos();
        $administracion = $this->administrador();

        $this->actingAs($administracion)
            ->getJson("/api/v1/equipos/{$equipo->id}/historial?desde=2026-11-10&hasta=2026-11-10")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.estado_nuevo', 'mantenimiento');

        $this->actingAs($administracion)
            ->getJson("/api/v1/equipos/{$equipo->id}/historial?desde=2026-11-10&hasta=2026-11-12")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($administracion)
            ->getJson("/api/v1/equipos/{$equipo->id}/historial?desde=2026-11-13")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.estado_nuevo', 'inactivo');

        $this->actingAs($administracion)
            ->getJson("/api/v1/equipos/{$equipo->id}/historial?hasta=2026-11-07")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.titulo', 'Estado inicial: Disponible');
    }

    public function test_ca090_los_filtros_invalidos_se_rechazan(): void
    {
        $equipo = Equipo::factory()->create();
        $administracion = $this->administrador();

        $this->actingAs($administracion)->getJson("/api/v1/equipos/{$equipo->id}/historial?tipo=compra")
            ->assertStatus(422)->assertJsonValidationErrors(['tipo']);

        $this->actingAs($administracion)->getJson("/api/v1/equipos/{$equipo->id}/historial?desde=2026-11-10&hasta=2026-11-01")
            ->assertStatus(422)->assertJsonValidationErrors(['hasta']);

        $this->actingAs($administracion)->getJson("/api/v1/equipos/{$equipo->id}/historial?desde=10-11-2026")
            ->assertStatus(422)->assertJsonValidationErrors(['desde']);
    }
}
