<?php

namespace Tests\Feature\Services\Availability;

use App\Models\Equipo;
use App\Services\Availability\ServicioDisponibilidad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConEquipos;
use Tests\TestCase;

#[CoversClass(ServicioDisponibilidad::class)]
class DisponibilidadServicioCalendarioTest extends TestCase
{
    use InteractuaConEquipos;
    use RefreshDatabase;

    private ServicioDisponibilidad $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->servicio = $this->app->make(ServicioDisponibilidad::class);
    }

    public function test_ca085_diferencia_reserva_alquiler_y_mantenimiento_con_sus_fechas(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-03', '2026-11-05', 'reserva');
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'alquiler');
        $this->bloquear($equipo, '2026-11-20', '2026-11-22', 'mantenimiento');

        $calendario = $this->servicio->calendario($equipo, '2026-11');

        $this->assertSame(['2026-11', '2026-11-01', '2026-11-30'], [$calendario['mes'], $calendario['inicio'], $calendario['fin']]);
        $this->assertSame(['reserva', 'alquiler', 'mantenimiento'], array_column($calendario['bloqueos'], 'tipo'));
        $this->assertSame(['Reservado', 'Alquilado', 'En mantenimiento'], array_column($calendario['bloqueos'], 'etiqueta'));
        $this->assertSame(['2026-11-03', '2026-11-05'], [$calendario['bloqueos'][0]['inicio'], $calendario['bloqueos'][0]['fin']]);
    }

    public function test_ca085_los_bloques_sin_fecha_de_fin_llegan_hasta_el_final_del_mes_y_los_liberados_no_aparecen(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-20', null, 'mantenimiento');
        $this->bloquear($equipo, '2026-11-04', '2026-11-06', 'reserva', liberado: true);

        $bloques = $this->servicio->calendario($equipo, '2026-11')['bloqueos'];

        $this->assertCount(1, $bloques);
        $this->assertSame('2026-11-30', $bloques[0]['fin']);
        $this->assertTrue($bloques[0]['sin_fecha_fin']);
    }

    public function test_ca086_recorta_los_bloques_que_empiezan_antes_o_terminan_despues_del_mes(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-10-01', '2026-10-10', 'reserva');
        $this->bloquear($equipo, '2026-10-28', '2026-11-03', 'alquiler');
        $this->bloquear($equipo, '2026-11-28', '2026-12-05', 'reserva');
        $this->bloquear($equipo, '2026-12-10', '2026-12-12', 'mantenimiento');

        $bloques = $this->servicio->calendario($equipo, '2026-11')['bloqueos'];

        $this->assertCount(2, $bloques);
        $this->assertSame(['2026-11-01', '2026-11-03'], [$bloques[0]['inicio'], $bloques[0]['fin']]);
        $this->assertSame(['2026-11-28', '2026-11-30'], [$bloques[1]['inicio'], $bloques[1]['fin']]);
    }

    public function test_ca086_al_cambiar_de_mes_se_devuelven_solo_los_bloques_de_ese_mes(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-28', '2026-12-05', 'reserva');
        $this->bloquear($equipo, '2026-12-10', '2026-12-12', 'mantenimiento');

        $bloques = $this->servicio->calendario($equipo, '2026-12')['bloqueos'];

        $this->assertSame(['2026-12-01', '2026-12-05'], [$bloques[0]['inicio'], $bloques[0]['fin']]);
        $this->assertSame('mantenimiento', $bloques[1]['tipo']);
        $this->assertSame([], $this->servicio->calendario($equipo, '2027-01')['bloqueos']);
    }

    public function test_ca086_un_mes_con_31_dias_y_febrero_se_calculan_bien(): void
    {
        $equipo = Equipo::factory()->create();

        $this->assertSame('2026-12-31', $this->servicio->calendario($equipo, '2026-12')['fin']);
        $this->assertSame('2026-02-28', $this->servicio->calendario($equipo, '2026-02')['fin']);
        $this->assertSame('2028-02-29', $this->servicio->calendario($equipo, '2028-02')['fin']);
    }
}
