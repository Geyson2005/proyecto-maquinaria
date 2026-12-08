<?php

namespace Tests\Feature\Services\Availability;

use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\Incidencia;
use App\Services\Availability\ServicioDisponibilidad;
use App\Services\Rentals\ServicioAlquiler;
use App\Services\Reservations\ServicioReserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConAlquileres;
use Tests\TestCase;

#[CoversClass(ServicioDisponibilidad::class)]
class DisponibilidadServicioIncidenciasTest extends TestCase
{
    use InteractuaConAlquileres;
    use RefreshDatabase;

    private ServicioDisponibilidad $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-12');
        $this->servicio = $this->app->make(ServicioDisponibilidad::class);
    }

    public function test_ca156_una_incidencia_abierta_o_en_revision_deja_al_equipo_no_disponible_con_su_motivo(): void
    {
        $abierta = Equipo::factory()->create();
        $enRevision = Equipo::factory()->create();
        Incidencia::factory()->create(['equipo_id' => $abierta->id]);
        Incidencia::factory()->enRevision()->create(['equipo_id' => $enRevision->id]);

        foreach ([$abierta, $enRevision] as $equipo) {
            $motivos = $this->servicio->motivosPara($equipo, '2026-11-20', '2026-11-25');

            $this->assertSame(['INCIDENCIA_ABIERTA', 'Incidencia abierta'], [$motivos[0]['codigo'], $motivos[0]['etiqueta']]);
        }
    }

    public function test_ca158_una_incidencia_resuelta_no_afecta_la_disponibilidad(): void
    {
        $equipo = Equipo::factory()->create();
        Incidencia::factory()->resuelta()->create(['equipo_id' => $equipo->id]);

        $this->assertSame([], $this->servicio->motivosPara($equipo, '2026-11-20', '2026-11-25'));
    }

    public function test_ca156_un_periodo_que_ya_termino_no_se_ve_afectado_por_la_incidencia_actual(): void
    {
        $equipo = Equipo::factory()->create();
        Incidencia::factory()->create(['equipo_id' => $equipo->id]);

        $this->assertSame([], $this->servicio->motivosPara($equipo, '2026-11-01', '2026-11-05'));
    }

    public function test_ca156_la_consulta_de_un_equipo_lo_muestra_no_disponible(): void
    {
        $equipo = Equipo::factory()->create();
        Incidencia::factory()->create(['equipo_id' => $equipo->id]);

        $resultado = $this->servicio->paraEquipo($equipo, '2026-11-20', '2026-11-25');

        $this->assertFalse($resultado['disponible']);
        $this->assertSame('INCIDENCIA_ABIERTA', $resultado['motivos'][0]['codigo']);
    }

    public function test_ca156_los_filtros_de_disponibilidad_consideran_la_incidencia(): void
    {
        Equipo::factory()->create(['codigo' => 'LIB-001']);
        $conIncidencia = Equipo::factory()->create(['codigo' => 'INC-001']);
        Incidencia::factory()->create(['equipo_id' => $conIncidencia->id]);

        $codigos = fn (string $filtro) => collect($this->servicio->consultar('2026-11-20', '2026-11-25', ['disponibilidad' => $filtro], 50)->items())
            ->map(fn (array $fila) => $fila['equipos']['codigo'])
            ->all();

        $this->assertSame(['LIB-001'], $codigos('disponible'));
        $this->assertSame(['INC-001'], $codigos('indisponible'));
    }

    public function test_ca156_un_equipo_danado_con_incidencia_informa_ambos_motivos(): void
    {
        $equipo = Equipo::factory()->danado()->create();
        Incidencia::factory()->create(['equipo_id' => $equipo->id]);

        $codigos = array_column($this->servicio->motivosPara($equipo, '2026-11-20', '2026-11-25'), 'codigo');

        $this->assertSame(['DANADO', 'INCIDENCIA_ABIERTA'], $codigos);
    }

    public function test_ca126_el_estado_del_equipo_ignora_los_bloqueos_y_la_consulta_completa_los_incluye(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-20', '2026-11-25', 'reserva');
        Incidencia::factory()->create(['equipo_id' => $equipo->id]);

        $this->assertSame(['INCIDENCIA_ABIERTA'], array_column($this->servicio->motivosEstadoPara($equipo, '2026-11-20', '2026-11-25'), 'codigo'));
        $this->assertSame(['INCIDENCIA_ABIERTA', 'RESERVADO'], array_column($this->servicio->motivosPara($equipo, '2026-11-20', '2026-11-25'), 'codigo'));
    }

    public function test_ca157_no_se_puede_reservar_ni_alquilar_un_equipo_con_una_incidencia_abierta(): void
    {
        $equipo = Equipo::factory()->create();
        Incidencia::factory()->create(['equipo_id' => $equipo->id]);
        $cliente = Cliente::factory()->create();
        $actor = $this->encargado();

        $reserva = $this->assertViolacion(
            fn () => $this->app->make(ServicioReserva::class)->crearDirecto($this->datosReservaDirecta($cliente, [$equipo->id]), $actor),
            'EQUIPO_NO_DISPONIBLE',
            409,
        );
        $alquiler = $this->assertViolacion(
            fn () => $this->app->make(ServicioAlquiler::class)->crearDirecto($this->datosAlquilerDirecto($cliente, [$equipo->id]), $actor),
            'EQUIPO_NO_DISPONIBLE',
            409,
        );

        $this->assertSame('INCIDENCIA_ABIERTA', $reserva['indisponible'][0]['motivos'][0]['codigo']);
        $this->assertSame('INCIDENCIA_ABIERTA', $alquiler['indisponible'][0]['motivos'][0]['codigo']);
        $this->assertDatabaseCount('reservas', 0);
        $this->assertDatabaseCount('alquileres', 0);
    }

    public function test_ca128_un_alquiler_pendiente_de_entrega_que_cubre_hoy_presenta_el_equipo_como_reservado(): void
    {
        $pendienteHoy = Equipo::factory()->create();
        $pendienteFuturo = Equipo::factory()->create();
        $this->crearAlquiler([$pendienteHoy], 'pendiente', '2026-11-10', '2026-11-15');
        $this->crearAlquiler([$pendienteFuturo], 'pendiente', '2026-12-10', '2026-12-15');

        $mapa = $this->servicio->estadosEfectivos(collect([$pendienteHoy, $pendienteFuturo]));

        $this->assertSame('reservado', $mapa[$pendienteHoy->id]);
        $this->assertSame('disponible', $mapa[$pendienteFuturo->id]);
        $this->assertSame('disponible', $pendienteHoy->fresh()->estado->value);
    }

    public function test_ca129_un_alquiler_activo_presenta_al_equipo_como_alquilado(): void
    {
        $equipo = Equipo::factory()->create();
        $this->crearAlquiler([$equipo], 'activo', '2026-11-10', '2026-11-15');

        $this->assertSame('alquilado', $this->servicio->estadosEfectivos(collect([$equipo->fresh()]))[$equipo->id]);
    }

    public function test_la_consulta_con_incidencias_usa_el_mismo_numero_de_consultas_con_pocos_y_muchos_equipos(): void
    {
        foreach (Equipo::factory()->count(2)->create() as $equipo) {
            Incidencia::factory()->create(['equipo_id' => $equipo->id]);
        }

        $consulta = fn () => $this->servicio->consultar('2026-11-20', '2026-11-25', [], 50);
        $pocos = $this->contarConsultas($consulta);

        foreach (Equipo::factory()->count(6)->create() as $equipo) {
            Incidencia::factory()->create(['equipo_id' => $equipo->id]);
        }

        $this->assertSame($pocos, $this->contarConsultas($consulta));
    }
}
