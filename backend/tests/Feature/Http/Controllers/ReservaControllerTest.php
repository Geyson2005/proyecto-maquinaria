<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\ReservaController;
use App\Models\CategoriaEquipo;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\Reserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConReservas;
use Tests\TestCase;

#[CoversClass(ReservaController::class)]
class ReservaControllerTest extends TestCase
{
    use InteractuaConReservas;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-01');
    }

    public function test_ca105_el_listado_es_paginado_e_incluye_cliente_y_equipos(): void
    {
        foreach (Reserva::factory()->count(4)->create() as $reserva) {
            $reserva->detalles()->create(['equipo_id' => Equipo::factory()->create()->id]);
        }

        $this->actingAs($this->encargado())
            ->getJson('/api/v1/reservas?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 4)
            ->assertJsonStructure(['data' => [['id', 'codigo', 'estado', 'cliente' => ['nombre'], 'detalles' => [['equipos' => ['codigo']]]]]]);
    }

    public function test_ca105_el_listado_se_filtra_por_estado_cliente_solicitud_periodo_y_texto(): void
    {
        $cliente = Cliente::factory()->create(['nombre' => 'Constructora Andina']);
        $activa = Reserva::factory()->entreFechas('2026-12-10', '2026-12-15')->create(['cliente_id' => $cliente->id, 'codigo' => 'RES-777777']);
        Reserva::factory()->cancelado()->entreFechas('2027-02-01', '2027-02-05')->create();
        $solicitud = $this->crearSolicitud([], 'aprobada');
        $conSolicitud = Reserva::factory()->paraSolicitud($solicitud)->create();
        $encargado = $this->encargado();

        $this->actingAs($encargado)->getJson('/api/v1/reservas?estado=cancelado')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($encargado)->getJson("/api/v1/reservas?cliente_id={$cliente->id}")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $activa->id);
        $this->actingAs($encargado)->getJson("/api/v1/reservas?solicitud_alquiler_id={$solicitud->id}")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $conSolicitud->id);
        $this->actingAs($encargado)->getJson('/api/v1/reservas?desde=2027-01-01&hasta=2027-03-01')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($encargado)->getJson('/api/v1/reservas?busqueda=RES-777777')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($encargado)->getJson('/api/v1/reservas?busqueda=andina')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_ca105_la_ficha_muestra_el_periodo_los_equipos_y_la_solicitud_de_origen(): void
    {
        $solicitud = $this->crearSolicitud([], 'aprobada');
        $reserva = Reserva::factory()->paraSolicitud($solicitud)->create();
        $reserva->detalles()->create(['equipo_id' => Equipo::factory()->create(['codigo' => 'EXC-001'])->id]);

        $this->actingAs($this->encargado())
            ->getJson("/api/v1/reservas/{$reserva->id}")
            ->assertOk()
            ->assertJsonPath('data.codigo', $reserva->codigo)
            ->assertJsonPath('data.solicitud_alquiler.codigo', $solicitud->codigo)
            ->assertJsonPath('data.detalles.0.equipos.codigo', 'EXC-001')
            ->assertJsonPath('data.fecha_inicio', '2026-12-10');
    }

    public function test_ca102_crea_la_reserva_desde_una_solicitud_aprobada(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create(['codigo' => 'EXC-001'])], 'aprobada');
        $encargado = $this->encargado();

        $this->actingAs($encargado)
            ->postJson('/api/v1/reservas', ['solicitud_alquiler_id' => $solicitud->id])
            ->assertCreated()
            ->assertJsonPath('data.estado', 'activo')
            ->assertJsonPath('data.solicitud_alquiler.codigo', $solicitud->codigo)
            ->assertJsonPath('data.detalles.0.equipos.codigo', 'EXC-001')
            ->assertJsonPath('data.creado_por', $encargado->id);

        $this->assertDatabaseCount('bloqueos_disponibilidad', 1);
    }

    public function test_ca103_una_solicitud_no_aprobada_o_ya_reservada_se_rechaza(): void
    {
        $pendiente = $this->crearSolicitud([Equipo::factory()->create()]);
        $aprobada = $this->crearSolicitud([Equipo::factory()->create()], 'aprobada');
        $encargado = $this->encargado();

        $this->actingAs($encargado)->postJson('/api/v1/reservas', ['solicitud_alquiler_id' => $pendiente->id])
            ->assertStatus(422)->assertJsonPath('codigo', 'SOLICITUD_NO_APROBADA');

        $this->actingAs($encargado)->postJson('/api/v1/reservas', ['solicitud_alquiler_id' => $aprobada->id])->assertCreated();
        $this->actingAs($encargado)->postJson('/api/v1/reservas', ['solicitud_alquiler_id' => $aprobada->id])
            ->assertStatus(409)->assertJsonPath('codigo', 'SOLICITUD_YA_RESERVADA');
    }

    public function test_ca104_la_solicitud_por_categoria_se_reserva_eligiendo_los_equipos(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        $equipos = Equipo::factory()->count(3)->create(['categoria_id' => $categoria->id]);
        $solicitud = $this->crearSolicitud([], 'aprobada');
        $solicitud->detalles()->create(['categoria_id' => $categoria->id, 'cantidad' => 2]);
        $encargado = $this->encargado();

        $this->actingAs($encargado)
            ->postJson('/api/v1/reservas', ['solicitud_alquiler_id' => $solicitud->id, 'ids_equipos' => [$equipos[0]->id]])
            ->assertStatus(422)->assertJsonValidationErrors(['ids_equipos']);

        $this->actingAs($encargado)
            ->postJson('/api/v1/reservas', ['solicitud_alquiler_id' => $solicitud->id, 'ids_equipos' => [$equipos[0]->id, $equipos[1]->id]])
            ->assertCreated()
            ->assertJsonCount(2, 'data.detalles');
    }

    public function test_ca105_crea_una_reserva_directa_con_cliente_periodo_y_equipos(): void
    {
        $cliente = Cliente::factory()->create();
        $equipo = Equipo::factory()->create();

        $this->actingAs($this->encargado())
            ->postJson('/api/v1/reservas', $this->datosReservaDirecta($cliente, [$equipo->id]))
            ->assertCreated()
            ->assertJsonPath('data.solicitud_alquiler', null)
            ->assertJsonPath('data.cliente.id', $cliente->id)
            ->assertJsonPath('data.fecha_fin', '2026-12-15');
    }

    public function test_ca105_la_reserva_directa_valida_los_datos(): void
    {
        $encargado = $this->encargado();
        $cliente = Cliente::factory()->create();

        $this->actingAs($encargado)->postJson('/api/v1/reservas', [])
            ->assertStatus(422)->assertJsonValidationErrors(['cliente_id', 'fecha_inicio', 'fecha_fin', 'ids_equipos']);

        $this->actingAs($encargado)
            ->postJson('/api/v1/reservas', $this->datosReservaDirecta($cliente, [Equipo::factory()->create()->id], ['fecha_inicio' => '2026-10-31']))
            ->assertStatus(422)->assertJsonValidationErrors(['fecha_inicio']);

        $this->actingAs($encargado)
            ->postJson('/api/v1/reservas', $this->datosReservaDirecta(Cliente::factory()->inactivo()->create(), [Equipo::factory()->create()->id]))
            ->assertStatus(422)->assertJsonValidationErrors(['cliente_id']);
    }

    public function test_ca106_si_el_equipo_ya_esta_ocupado_responde_409_con_el_detalle_y_no_crea_nada(): void
    {
        $equipo = Equipo::factory()->create(['codigo' => 'EXC-001']);
        $this->bloquear($equipo, '2026-12-12', '2026-12-13', 'reserva');

        $this->actingAs($this->encargado())
            ->postJson('/api/v1/reservas', $this->datosReservaDirecta(Cliente::factory()->create(), [$equipo->id]))
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'EQUIPO_NO_DISPONIBLE')
            ->assertJsonPath('indisponible.0.codigo', 'EXC-001');

        $this->assertDatabaseCount('reservas', 0);
    }

    public function test_ca107_tras_reservar_el_equipo_aparece_no_disponible_en_la_consulta_de_disponibilidad(): void
    {
        $equipo = Equipo::factory()->create();
        $encargado = $this->encargado();

        $this->actingAs($encargado)->postJson('/api/v1/reservas', $this->datosReservaDirecta(Cliente::factory()->create(), [$equipo->id]))->assertCreated();

        $this->actingAs($encargado)
            ->getJson("/api/v1/equipos/{$equipo->id}/disponibilidad?inicio=2026-12-12&fin=2026-12-13")
            ->assertOk()
            ->assertJsonPath('data.disponible', false)
            ->assertJsonPath('data.motivos.0.codigo', 'RESERVADO');

        $this->actingAs($encargado)
            ->getJson("/api/v1/equipos/{$equipo->id}/disponibilidad?inicio=2026-12-16&fin=2026-12-20")
            ->assertOk()->assertJsonPath('data.disponible', true);
    }

    public function test_ca108_dos_reservas_para_el_mismo_equipo_y_periodo_solo_aceptan_la_primera(): void
    {
        $equipo = Equipo::factory()->create();
        $encargado = $this->encargado();
        $datos = $this->datosReservaDirecta(Cliente::factory()->create(), [$equipo->id]);

        $this->actingAs($encargado)->postJson('/api/v1/reservas', $datos)->assertCreated();
        $this->actingAs($encargado)->postJson('/api/v1/reservas', $datos)->assertStatus(409)->assertJsonPath('codigo', 'EQUIPO_NO_DISPONIBLE');

        $this->assertDatabaseCount('reservas', 1);
        $this->assertDatabaseCount('bloqueos_disponibilidad', 1);
    }

    public function test_ca105_solo_el_administrador_y_el_encargado_gestionan_reservas(): void
    {
        $datos = $this->datosReservaDirecta(Cliente::factory()->create(), [Equipo::factory()->create()->id]);
        $reserva = Reserva::factory()->create();

        foreach ([$this->tecnico(), $this->asistente()] as $usuario) {
            $this->actingAs($usuario)->getJson('/api/v1/reservas')->assertForbidden();
            $this->actingAs($usuario)->getJson("/api/v1/reservas/{$reserva->id}")->assertForbidden();
            $this->actingAs($usuario)->postJson('/api/v1/reservas', $datos)->assertForbidden();
        }

        $this->assertDatabaseCount('bloqueos_disponibilidad', 0);
    }

    public function test_ca105_los_campos_protegidos_no_se_asignan_en_masa(): void
    {
        $encargado = $this->encargado();
        $datos = array_merge(
            $this->datosReservaDirecta(Cliente::factory()->create(), [Equipo::factory()->create()->id]),
            ['estado' => 'convertida', 'codigo' => 'RES-000001', 'creado_por' => 999, 'cancelado_por' => 999],
        );

        $this->actingAs($encargado)
            ->postJson('/api/v1/reservas', $datos)
            ->assertCreated()
            ->assertJsonPath('data.estado', 'activo')
            ->assertJsonPath('data.creado_por', $encargado->id)
            ->assertJsonPath('data.cancelado_por', null);
    }
}
