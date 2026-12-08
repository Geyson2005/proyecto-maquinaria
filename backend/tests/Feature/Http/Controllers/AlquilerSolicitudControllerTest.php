<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\SolicitudAlquilerController;
use App\Models\CategoriaEquipo;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\SolicitudAlquiler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractuaConReservas;
use Tests\TestCase;

#[CoversClass(SolicitudAlquilerController::class)]
class AlquilerSolicitudControllerTest extends TestCase
{
    use InteractuaConReservas;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-01');
    }

    public function test_ca099_el_listado_es_paginado_e_incluye_cliente_items_y_reservas(): void
    {
        foreach (range(1, 5) as $ignorado) {
            $this->crearSolicitud([Equipo::factory()->create()]);
        }

        $this->actingAs($this->encargado())
            ->getJson('/api/v1/solicitudes-alquiler?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 5)
            ->assertJsonStructure(['data' => [['id', 'codigo', 'estado', 'etiqueta_estado', 'cliente' => ['id', 'nombre'], 'detalles' => [['equipos' => ['codigo']]], 'reservas']]]);
    }

    public function test_ca099_el_listado_se_filtra_por_estado_cliente_origen_periodo_y_texto(): void
    {
        $andina = Cliente::factory()->create(['nombre' => 'Constructora Andina']);
        $this->crearSolicitud([Equipo::factory()->create()], 'pendiente', '2026-12-10', '2026-12-15', $andina);
        $aprobada = $this->crearSolicitud([Equipo::factory()->create()], 'aprobada', '2027-02-01', '2027-02-05');
        SolicitudAlquiler::factory()->create(['codigo' => 'REQ-777777']);
        $asistente = SolicitudAlquiler::factory()->desdeAsistente()->create();
        $encargado = $this->encargado();

        $this->actingAs($encargado)->getJson('/api/v1/solicitudes-alquiler?estado=aprobada')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $aprobada->id);

        $this->actingAs($encargado)->getJson("/api/v1/solicitudes-alquiler?cliente_id={$andina->id}")
            ->assertOk()->assertJsonCount(1, 'data');

        $this->actingAs($encargado)->getJson('/api/v1/solicitudes-alquiler?origen=asistente')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $asistente->id);

        $this->actingAs($encargado)->getJson('/api/v1/solicitudes-alquiler?desde=2027-01-01&hasta=2027-03-01')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $aprobada->id);

        $this->actingAs($encargado)->getJson('/api/v1/solicitudes-alquiler?busqueda=REQ-777777')
            ->assertOk()->assertJsonCount(1, 'data');

        $this->actingAs($encargado)->getJson('/api/v1/solicitudes-alquiler?busqueda=andina')
            ->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_ca099_el_listado_muestra_la_mas_reciente_primero_y_rechaza_filtros_invalidos(): void
    {
        $primera = $this->crearSolicitud([Equipo::factory()->create()]);
        $segunda = $this->crearSolicitud([Equipo::factory()->create()]);
        $encargado = $this->encargado();

        $this->actingAs($encargado)->getJson('/api/v1/solicitudes-alquiler')
            ->assertOk()->assertJsonPath('data.0.id', $segunda->id)->assertJsonPath('data.1.id', $primera->id);

        $this->actingAs($encargado)->getJson('/api/v1/solicitudes-alquiler?estado=desconocido')->assertStatus(422)->assertJsonValidationErrors(['estado']);
        $this->actingAs($encargado)->getJson('/api/v1/solicitudes-alquiler?per_page=101')->assertStatus(422)->assertJsonValidationErrors(['per_page']);
    }

    public function test_ca099_solo_el_administrador_y_el_encargado_consultan_las_solicitudes(): void
    {
        $this->actingAs($this->administrador())->getJson('/api/v1/solicitudes-alquiler')->assertOk();
        $this->actingAs($this->encargado())->getJson('/api/v1/solicitudes-alquiler')->assertOk();
        $this->actingAs($this->tecnico())->getJson('/api/v1/solicitudes-alquiler')->assertForbidden();
        $this->actingAs($this->asistente())->getJson('/api/v1/solicitudes-alquiler')->assertForbidden();
    }

    public function test_ca100_la_ficha_muestra_la_trazabilidad_los_items_y_quien_decidio(): void
    {
        $equipo = Equipo::factory()->create(['codigo' => 'EXC-001']);
        $solicitud = $this->crearSolicitud([$equipo], 'aprobada');

        $this->actingAs($this->encargado())
            ->getJson("/api/v1/solicitudes-alquiler/{$solicitud->id}")
            ->assertOk()
            ->assertJsonPath('data.codigo', $solicitud->codigo)
            ->assertJsonPath('data.etiqueta_estado', 'Aprobada')
            ->assertJsonPath('data.creador.id', $solicitud->creado_por)
            ->assertJsonPath('data.responsable_decision.id', $solicitud->decidido_por)
            ->assertJsonPath('data.detalles.0.equipos.codigo', 'EXC-001')
            ->assertJsonPath('data.inicio_solicitado', '2026-12-10');
    }

    public function test_ca100_una_solicitud_inexistente_responde_404(): void
    {
        $this->actingAs($this->encargado())
            ->getJson('/api/v1/solicitudes-alquiler/999999')
            ->assertNotFound()
            ->assertJsonPath('codigo', 'NOT_FOUND');
    }

    public function test_ca091_el_registro_crea_la_solicitud_pendiente_con_sus_items_y_el_creador(): void
    {
        $encargado = $this->encargado();
        $equipo = Equipo::factory()->create(['codigo' => 'EXC-001']);

        $this->actingAs($encargado)
            ->postJson('/api/v1/solicitudes-alquiler', $this->datosSolicitud([['equipo_id' => $equipo->id]]))
            ->assertCreated()
            ->assertJsonPath('data.estado', 'pendiente')
            ->assertJsonPath('data.origen', 'interno')
            ->assertJsonPath('data.detalles.0.equipos.codigo', 'EXC-001')
            ->assertJsonPath('data.creador.id', $encargado->id);

        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'solicitud_alquiler.creada', 'usuario_id' => $encargado->id]);
    }

    public function test_ca093_el_registro_admite_items_por_categoria_con_cantidad(): void
    {
        $categoria = CategoriaEquipo::factory()->create(['nombre' => 'Excavadoras']);
        Equipo::factory()->count(2)->create(['categoria_id' => $categoria->id]);

        $this->actingAs($this->encargado())
            ->postJson('/api/v1/solicitudes-alquiler', $this->datosSolicitud([['categoria_id' => $categoria->id, 'cantidad' => 2]]))
            ->assertCreated()
            ->assertJsonPath('data.detalles.0.categoria.nombre', 'Excavadoras')
            ->assertJsonPath('data.detalles.0.cantidad', 2)
            ->assertJsonPath('data.detalles.0.equipos', null);
    }

    public function test_ca092_un_equipo_no_disponible_responde_409_con_el_motivo_por_equipo(): void
    {
        $equipo = Equipo::factory()->create(['codigo' => 'EXC-001']);
        $this->bloquear($equipo, '2026-12-12', '2026-12-14', 'reserva');

        $this->actingAs($this->encargado())
            ->postJson('/api/v1/solicitudes-alquiler', $this->datosSolicitud([['equipo_id' => $equipo->id]]))
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'EQUIPO_NO_DISPONIBLE')
            ->assertJsonPath('indisponible.0.codigo', 'EXC-001')
            ->assertJsonPath('indisponible.0.motivos.0.codigo', 'RESERVADO')
            ->assertJsonPath('indisponible.0.motivos.0.desde', '2026-12-12');

        $this->assertDatabaseCount('solicitudes_alquiler', 0);
    }

    public static function datosInvalidos(): array
    {
        return [
            'sin periodo' => [['inicio_solicitado' => null, 'fin_solicitado' => null], ['fin_solicitado', 'inicio_solicitado']],
            'fin antes de inicio' => [['fin_solicitado' => '2026-12-01'], ['fin_solicitado']],
            'sin cliente' => [['cliente_id' => null], ['cliente_id']],
            'cliente inexistente' => [['cliente_id' => 999999], ['cliente_id']],
            'sin items' => [['detalles' => []], ['detalles']],
            'notas demasiado largas' => [['notas' => str_repeat('n', 2001)], ['notas']],
        ];
    }

    #[DataProvider('datosInvalidos')]
    public function test_ca094_los_datos_invalidos_se_rechazan_con_errores_por_campo(array $cambios, array $campos): void
    {
        $datos = array_merge($this->datosSolicitud([['equipo_id' => Equipo::factory()->create()->id]]), $cambios);

        $this->actingAs($this->encargado())
            ->postJson('/api/v1/solicitudes-alquiler', $datos)
            ->assertStatus(422)
            ->assertJsonValidationErrors($campos);

        $this->assertDatabaseCount('solicitudes_alquiler', 0);
    }

    public function test_ca094_un_item_debe_pedir_un_equipo_o_una_categoria_pero_no_ambos_ni_ninguno(): void
    {
        $equipo = Equipo::factory()->create();
        $categoria = CategoriaEquipo::factory()->create();
        $encargado = $this->encargado();

        $this->actingAs($encargado)
            ->postJson('/api/v1/solicitudes-alquiler', $this->datosSolicitud([['equipo_id' => $equipo->id, 'categoria_id' => $categoria->id]]))
            ->assertStatus(422)->assertJsonValidationErrors(['detalles.0.equipo_id']);

        $this->actingAs($encargado)
            ->postJson('/api/v1/solicitudes-alquiler', $this->datosSolicitud([[]]))
            ->assertStatus(422)->assertJsonValidationErrors(['detalles.0.equipo_id']);
    }

    public function test_ca094_un_equipo_concreto_se_pide_con_cantidad_uno_y_sin_repetirse(): void
    {
        $equipo = Equipo::factory()->create();
        $encargado = $this->encargado();

        $this->actingAs($encargado)
            ->postJson('/api/v1/solicitudes-alquiler', $this->datosSolicitud([['equipo_id' => $equipo->id, 'cantidad' => 2]]))
            ->assertStatus(422)->assertJsonValidationErrors(['detalles.0.cantidad']);

        $this->actingAs($encargado)
            ->postJson('/api/v1/solicitudes-alquiler', $this->datosSolicitud([['equipo_id' => $equipo->id], ['equipo_id' => $equipo->id]]))
            ->assertStatus(422)->assertJsonValidationErrors(['detalles.1.equipo_id']);
    }

    public function test_ca094_una_categoria_no_puede_repetirse_en_la_solicitud(): void
    {
        $categoria = CategoriaEquipo::factory()->create();

        $this->actingAs($this->encargado())
            ->postJson('/api/v1/solicitudes-alquiler', $this->datosSolicitud([
                ['categoria_id' => $categoria->id, 'cantidad' => 1], ['categoria_id' => $categoria->id, 'cantidad' => 2],
            ]))
            ->assertStatus(422)->assertJsonValidationErrors(['detalles.1.categoria_id']);
    }

    public function test_ca094_un_cliente_desactivado_y_una_fecha_pasada_se_rechazan_con_422(): void
    {
        $equipo = Equipo::factory()->create();
        $encargado = $this->encargado();

        $this->actingAs($encargado)
            ->postJson('/api/v1/solicitudes-alquiler', $this->datosSolicitud([['equipo_id' => $equipo->id]], Cliente::factory()->inactivo()->create()))
            ->assertStatus(422)->assertJsonValidationErrors(['cliente_id']);

        $this->actingAs($encargado)
            ->postJson('/api/v1/solicitudes-alquiler', $this->datosSolicitud([['equipo_id' => $equipo->id]], null, ['inicio_solicitado' => '2026-10-31']))
            ->assertStatus(422)->assertJsonValidationErrors(['inicio_solicitado']);
    }

    public function test_ca094_solo_el_administrador_y_el_encargado_registran_solicitudes(): void
    {
        $datos = $this->datosSolicitud([['equipo_id' => Equipo::factory()->create()->id]]);

        $this->actingAs($this->tecnico())->postJson('/api/v1/solicitudes-alquiler', $datos)->assertForbidden();
        $this->actingAs($this->asistente())->postJson('/api/v1/solicitudes-alquiler', $datos)->assertForbidden();

        $this->assertDatabaseCount('solicitudes_alquiler', 0);
    }

    public function test_ca101_modifica_una_solicitud_pendiente_y_registra_quien_la_modifico(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()]);
        $nuevo = Equipo::factory()->create(['codigo' => 'NUE-001']);
        $editor = $this->administrador();

        $this->actingAs($editor)
            ->putJson("/api/v1/solicitudes-alquiler/{$solicitud->id}", $this->datosSolicitud(
                [['equipo_id' => $nuevo->id]], $solicitud->cliente, ['notas' => 'Cambio de equipo'],
            ))
            ->assertOk()
            ->assertJsonPath('data.notas', 'Cambio de equipo')
            ->assertJsonPath('data.detalles.0.equipos.codigo', 'NUE-001')
            ->assertJsonPath('data.actualizado_por', $editor->id);
    }

    public function test_ca101_una_solicitud_que_no_esta_pendiente_no_se_puede_modificar(): void
    {
        $equipo = Equipo::factory()->create();
        $solicitud = $this->crearSolicitud([$equipo], 'aprobada');

        $this->actingAs($this->encargado())
            ->putJson("/api/v1/solicitudes-alquiler/{$solicitud->id}", $this->datosSolicitud([['equipo_id' => $equipo->id]], $solicitud->cliente, ['notas' => 'Intento']))
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'SOLICITUD_NO_EDITABLE');
    }

    public function test_ca091_los_campos_protegidos_no_se_asignan_en_masa(): void
    {
        $encargado = $this->encargado();
        $equipo = Equipo::factory()->create();

        $this->actingAs($encargado)
            ->postJson('/api/v1/solicitudes-alquiler', array_merge($this->datosSolicitud([['equipo_id' => $equipo->id]]), [
                'estado' => 'aprobada', 'origen' => 'asistente', 'codigo' => 'REQ-000001', 'creado_por' => 999, 'decidido_por' => 999,
            ]))
            ->assertCreated()
            ->assertJsonPath('data.estado', 'pendiente')
            ->assertJsonPath('data.origen', 'interno')
            ->assertJsonPath('data.creador.id', $encargado->id)
            ->assertJsonPath('data.responsableDecision', null);
    }
}
