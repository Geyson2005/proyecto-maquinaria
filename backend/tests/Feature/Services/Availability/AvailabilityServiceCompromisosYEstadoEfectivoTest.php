<?php

namespace Tests\Feature\Services\Availability;

use App\Models\Equipment;
use App\Services\Availability\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractsWithEquipment;
use Tests\TestCase;


#[CoversClass(AvailabilityService::class)]
class AvailabilityServiceCompromisosYEstadoEfectivoTest extends TestCase
{
    use InteractsWithEquipment;
    use RefreshDatabase;

    private AvailabilityService $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-12');
        $this->servicio = $this->app->make(AvailabilityService::class);
    }

    public function test_ca065_lista_las_reservas_y_alquileres_vigentes_ordenados_con_su_tipo_y_fechas(): void
    {
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-12-01', null, 'alquiler');
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'reserva');

        $compromisos = $this->servicio->activeCommitments($equipo);

        $this->assertCount(2, $compromisos);
        $this->assertSame(['reservation', 'Reservado', '2026-11-10', '2026-11-15'], [$compromisos[0]['type'], $compromisos[0]['label'], $compromisos[0]['from'], $compromisos[0]['to']]);
        $this->assertSame(['rental', '2026-12-01', null], [$compromisos[1]['type'], $compromisos[1]['from'], $compromisos[1]['to']]);
    }

    public function test_ca064_no_cuentan_los_bloqueos_liberados_los_terminados_ni_los_de_mantenimiento(): void
    {
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-10-01', '2026-10-05', 'reserva');
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'alquiler', liberado: true);
        $this->bloquear($equipo, '2026-11-20', '2026-11-25', 'mantenimiento');

        $this->assertSame([], $this->servicio->activeCommitments($equipo));
    }

    public function test_ca065_una_reserva_que_termina_hoy_todavia_es_un_compromiso_vigente(): void
    {
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-11-08', '2026-11-12', 'reserva');

        $this->assertCount(1, $this->servicio->activeCommitments($equipo));
    }

    public function test_ca071_un_equipo_disponible_con_reserva_que_cubre_hoy_se_presenta_como_reservado(): void
    {
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'reserva');

        $mapa = $this->servicio->effectiveStatuses(collect([$equipo]));

        $this->assertSame('reserved', $mapa[$equipo->id]);
        $this->assertSame('available', $equipo->fresh()->status->value);
    }

    public function test_ca071_no_se_presenta_reservado_si_la_reserva_es_futura_terminada_o_liberada(): void
    {
        $futura = Equipment::factory()->create();
        $this->bloquear($futura, '2026-11-20', '2026-11-25', 'reserva');
        $terminada = Equipment::factory()->create();
        $this->bloquear($terminada, '2026-11-05', '2026-11-08', 'reserva');
        $liberada = Equipment::factory()->create();
        $this->bloquear($liberada, '2026-11-10', '2026-11-15', 'reserva', liberado: true);

        $mapa = $this->servicio->effectiveStatuses(collect([$futura, $terminada, $liberada]));

        $this->assertSame(['available', 'available', 'available'], array_values($mapa));
    }

    public function test_ca071_solo_un_equipo_fisicamente_disponible_se_presenta_como_reservado(): void
    {
        $enMantenimiento = Equipment::factory()->inMaintenance()->create();
        $this->bloquear($enMantenimiento, '2026-11-10', '2026-11-15', 'reserva');

        $this->assertSame('maintenance', $this->servicio->effectiveStatuses(collect([$enMantenimiento]))[$enMantenimiento->id]);
    }

    public function test_ca071_un_alquiler_no_se_presenta_como_reservado(): void
    {
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'alquiler');

        $this->assertSame('available', $this->servicio->effectiveStatuses(collect([$equipo]))[$equipo->id]);
    }

    public function test_ca071_el_estado_efectivo_de_muchos_equipos_usa_una_sola_consulta_de_bloqueos(): void
    {
        $pocos = Equipment::factory()->count(2)->create();
        $muchos = Equipment::factory()->count(8)->create();

        $consultasPocos = $this->contarConsultas(fn () => $this->servicio->effectiveStatuses($pocos));
        $consultasMuchos = $this->contarConsultas(fn () => $this->servicio->effectiveStatuses($muchos));

        $this->assertSame($consultasPocos, $consultasMuchos);
    }
}