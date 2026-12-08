<?php

namespace Tests\Feature\Services\Availability;

use App\Models\Equipo;
use App\Services\Availability\ServicioDisponibilidad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConEquipos;
use Tests\TestCase;

#[CoversClass(ServicioDisponibilidad::class)]
class DisponibilidadServicioCompromisosYEstadoEfectivoTest extends TestCase
{
    use InteractuaConEquipos;
    use RefreshDatabase;

    private ServicioDisponibilidad $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-12');
        $this->servicio = $this->app->make(ServicioDisponibilidad::class);
    }

    public function test_ca065_lista_las_reservas_y_alquileres_vigentes_ordenados_con_su_tipo_y_fechas(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-12-01', null, 'alquiler');
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'reserva');

        $compromisos = $this->servicio->compromisosActivos($equipo);

        $this->assertCount(2, $compromisos);
        $this->assertSame(['reserva', 'Reservado', '2026-11-10', '2026-11-15'], [$compromisos[0]['tipo'], $compromisos[0]['etiqueta'], $compromisos[0]['desde'], $compromisos[0]['hasta']]);
        $this->assertSame(['alquiler', '2026-12-01', null], [$compromisos[1]['tipo'], $compromisos[1]['desde'], $compromisos[1]['hasta']]);
    }

    public function test_ca064_no_cuentan_los_bloqueos_liberados_los_terminados_ni_los_de_mantenimiento(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-10-01', '2026-10-05', 'reserva');
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'alquiler', liberado: true);
        $this->bloquear($equipo, '2026-11-20', '2026-11-25', 'mantenimiento');

        $this->assertSame([], $this->servicio->compromisosActivos($equipo));
    }

    public function test_ca065_una_reserva_que_termina_hoy_todavia_es_un_compromiso_vigente(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-08', '2026-11-12', 'reserva');

        $this->assertCount(1, $this->servicio->compromisosActivos($equipo));
    }

    public function test_ca071_un_equipo_disponible_con_reserva_que_cubre_hoy_se_presenta_como_reservado(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'reserva');

        $mapa = $this->servicio->estadosEfectivos(collect([$equipo]));

        $this->assertSame('reservado', $mapa[$equipo->id]);
        $this->assertSame('disponible', $equipo->fresh()->estado->value);
    }

    public function test_ca071_no_se_presenta_reservado_si_la_reserva_es_futura_terminada_o_liberada(): void
    {
        $futura = Equipo::factory()->create();
        $this->bloquear($futura, '2026-11-20', '2026-11-25', 'reserva');
        $terminada = Equipo::factory()->create();
        $this->bloquear($terminada, '2026-11-05', '2026-11-08', 'reserva');
        $liberada = Equipo::factory()->create();
        $this->bloquear($liberada, '2026-11-10', '2026-11-15', 'reserva', liberado: true);

        $mapa = $this->servicio->estadosEfectivos(collect([$futura, $terminada, $liberada]));

        $this->assertSame(['disponible', 'disponible', 'disponible'], array_values($mapa));
    }

    public function test_ca071_solo_un_equipo_fisicamente_disponible_se_presenta_como_reservado(): void
    {
        $enMantenimiento = Equipo::factory()->enMantenimiento()->create();
        $this->bloquear($enMantenimiento, '2026-11-10', '2026-11-15', 'reserva');

        $this->assertSame('mantenimiento', $this->servicio->estadosEfectivos(collect([$enMantenimiento]))[$enMantenimiento->id]);
    }

    public function test_ca071_un_alquiler_no_se_presenta_como_reservado(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'alquiler');

        $this->assertSame('disponible', $this->servicio->estadosEfectivos(collect([$equipo]))[$equipo->id]);
    }

    public function test_ca071_el_estado_efectivo_de_muchos_equipos_usa_una_sola_consulta_de_bloqueos(): void
    {
        $pocos = Equipo::factory()->count(2)->create();
        $muchos = Equipo::factory()->count(8)->create();

        $consultasPocos = $this->contarConsultas(fn () => $this->servicio->estadosEfectivos($pocos));
        $consultasMuchos = $this->contarConsultas(fn () => $this->servicio->estadosEfectivos($muchos));

        $this->assertSame($consultasPocos, $consultasMuchos);
    }
}
