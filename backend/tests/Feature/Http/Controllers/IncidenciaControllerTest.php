<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\IncidenciaController;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\Incidencia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConAlquileres;
use Tests\TestCase;

#[CoversClass(IncidenciaController::class)]
class IncidenciaControllerTest extends TestCase
{
    use InteractuaConAlquileres;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-12');
    }

    private function datos(Equipo $equipo, array $cambios = []): array
    {
        return array_merge([
            'equipo_id' => $equipo->id,
            'tipo' => 'dano',
            'gravedad' => 'alta',
            'descripcion' => 'Fuga de aceite en el brazo hidráulico',
        ], $cambios);
    }

    public function test_ca154_registra_una_incidencia_manual_abierta_y_bloqueante(): void
    {
        $equipo = Equipo::factory()->create();
        $encargado = $this->encargado();

        $this->actingAs($encargado)
            ->postJson('/api/v1/incidencias', $this->datos($equipo))
            ->assertCreated()
            ->assertJsonPath('data.estado', 'abierta')
            ->assertJsonPath('data.etiqueta_estado', 'Abierta')
            ->assertJsonPath('data.bloquea_disponibilidad', true)
            ->assertJsonPath('data.origen', 'manual')
            ->assertJsonPath('data.reportador.id', $encargado->id)
            ->assertJsonPath('data.equipos.codigo', $equipo->codigo);

        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'incidencia.creada', 'usuario_id' => $encargado->id]);
    }

    public function test_ca154_el_tecnico_y_el_administrador_tambien_registran_incidencias(): void
    {
        $equipo = Equipo::factory()->create();

        $this->actingAs($this->tecnico())->postJson('/api/v1/incidencias', $this->datos($equipo))->assertCreated();
        $this->actingAs($this->administrador())->postJson('/api/v1/incidencias', $this->datos($equipo, ['tipo' => 'falla_funcionamiento']))->assertCreated();
    }

    public function test_ca155_los_datos_incompletos_se_rechazan_con_mensajes_claros(): void
    {
        $this->actingAs($this->encargado())
            ->postJson('/api/v1/incidencias', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['equipo_id', 'tipo', 'gravedad', 'descripcion'])
            ->assertJsonPath('errors.tipo.0', 'Indique el tipo de incidencia.')
            ->assertJsonPath('errors.descripcion.0', 'Describa la incidencia.');

        $this->assertDatabaseCount('incidencias', 0);
    }

    public function test_ca155_rechaza_un_equipo_inexistente_y_valores_desconocidos(): void
    {
        $equipo = Equipo::factory()->create();
        $encargado = $this->encargado();

        $this->actingAs($encargado)->postJson('/api/v1/incidencias', $this->datos($equipo, ['equipo_id' => 999999]))
            ->assertStatus(422)->assertJsonValidationErrors(['equipo_id']);

        $this->actingAs($encargado)->postJson('/api/v1/incidencias', $this->datos($equipo, ['tipo' => 'robo', 'gravedad' => 'grave']))
            ->assertStatus(422)->assertJsonValidationErrors(['tipo', 'gravedad']);
    }

    public function test_ca154_los_campos_protegidos_no_se_asignan_en_masa(): void
    {
        $encargado = $this->encargado();

        $this->actingAs($encargado)
            ->postJson('/api/v1/incidencias', array_merge($this->datos(Equipo::factory()->create()), [
                'estado' => 'resuelta', 'codigo' => 'INC-000001', 'origen' => 'devolucion', 'reportado_por' => 999, 'resuelto_por' => 999,
            ]))
            ->assertCreated()
            ->assertJsonPath('data.estado', 'abierta')
            ->assertJsonPath('data.origen', 'manual')
            ->assertJsonPath('data.reportador.id', $encargado->id)
            ->assertJsonPath('data.responsableResolucion', null);
    }

    public function test_ca154_el_asistente_no_registra_incidencias(): void
    {
        $this->actingAs($this->asistente())
            ->postJson('/api/v1/incidencias', $this->datos(Equipo::factory()->create()))
            ->assertForbidden();

        $this->assertDatabaseCount('incidencias', 0);
    }

    public function test_ca159_el_listado_es_paginado_con_el_equipo_y_se_filtra_por_estado_tipo_severidad_equipo_y_texto(): void
    {
        $equipo = Equipo::factory()->create(['codigo' => 'EXC-001']);
        Incidencia::factory()->create(['equipo_id' => $equipo->id, 'tipo' => 'dano', 'gravedad' => 'alta', 'descripcion' => 'Fuga de aceite']);
        Incidencia::factory()->enRevision()->create(['tipo' => 'falla_funcionamiento', 'gravedad' => 'baja', 'descripcion' => 'No arranca']);
        Incidencia::factory()->resuelta()->create();
        $tecnico = $this->tecnico();

        $this->actingAs($tecnico)->getJson('/api/v1/incidencias?per_page=2')
            ->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 3)
            ->assertJsonStructure(['data' => [[
                'id', 'codigo', 'etiqueta_tipo', 'etiqueta_gravedad', 'etiqueta_estado', 'bloquea_disponibilidad',
                'equipos' => ['codigo'], 'reportador' => ['nombre'],
            ]]]);

        $this->actingAs($tecnico)->getJson('/api/v1/incidencias?estado=en_revision')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($tecnico)->getJson('/api/v1/incidencias?tipo=falla_funcionamiento')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($tecnico)->getJson('/api/v1/incidencias?gravedad=alta')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($tecnico)->getJson("/api/v1/incidencias?equipo_id={$equipo->id}")->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($tecnico)->getJson('/api/v1/incidencias?busqueda=arranca')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($tecnico)->getJson('/api/v1/incidencias?busqueda=EXC-001')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_ca159_los_roles_internos_consultan_y_el_asistente_no_y_los_filtros_invalidos_se_rechazan(): void
    {
        $incidencia = Incidencia::factory()->create();

        foreach ([$this->administrador(), $this->encargado(), $this->tecnico()] as $usuario) {
            $this->actingAs($usuario)->getJson('/api/v1/incidencias')->assertOk();
            $this->actingAs($usuario)->getJson("/api/v1/incidencias/{$incidencia->id}")->assertOk()->assertJsonPath('data.codigo', $incidencia->codigo);
        }

        $this->actingAs($this->asistente())->getJson('/api/v1/incidencias')->assertForbidden();
        $this->actingAs($this->administrador())->getJson('/api/v1/incidencias?estado=cerrada')->assertStatus(422)->assertJsonValidationErrors(['estado']);
        $this->actingAs($this->administrador())->getJson('/api/v1/incidencias/999999')->assertNotFound()->assertJsonPath('codigo', 'NOT_FOUND');
    }

    public function test_ca159_el_tecnico_revisa_la_incidencia_y_un_equipo_danado_pasa_a_mantenimiento(): void
    {
        $equipo = Equipo::factory()->danado()->create();
        $incidencia = Incidencia::factory()->create(['equipo_id' => $equipo->id]);
        $tecnico = $this->tecnico();

        $this->actingAs($tecnico)
            ->postJson("/api/v1/incidencias/{$incidencia->id}/revisar")
            ->assertOk()
            ->assertJsonPath('data.estado', 'en_revision')
            ->assertJsonPath('data.revisor.id', $tecnico->id);

        $this->assertSame('mantenimiento', $equipo->fresh()->estado->value);

        $this->actingAs($tecnico)->postJson("/api/v1/incidencias/{$incidencia->id}/revisar")
            ->assertStatus(422)->assertJsonPath('codigo', 'TRANSICION_INCIDENCIA_INVALIDA');
    }

    public function test_ca161_el_encargado_y_el_asistente_no_revisan_ni_resuelven(): void
    {
        $incidencia = Incidencia::factory()->create();

        foreach ([$this->encargado(), $this->asistente()] as $usuario) {
            $this->actingAs($usuario)->postJson("/api/v1/incidencias/{$incidencia->id}/revisar")->assertForbidden();
            $this->actingAs($usuario)->postJson("/api/v1/incidencias/{$incidencia->id}/resolver", ['notas_resolucion' => 'Reparado'])->assertForbidden();
        }

        $this->assertSame('abierta', $incidencia->fresh()->estado->value);
    }

    public function test_ca159_el_tecnico_y_el_administrador_resuelven_con_notas_usuario_y_fecha(): void
    {
        $tecnico = $this->tecnico();

        $this->actingAs($tecnico)
            ->postJson('/api/v1/incidencias/'.Incidencia::factory()->create()->id.'/resolver', ['notas_resolucion' => 'Se cambió el sello'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'resuelta')
            ->assertJsonPath('data.notas_resolucion', 'Se cambió el sello')
            ->assertJsonPath('data.responsable_resolucion.id', $tecnico->id)
            ->assertJsonPath('data.bloquea_disponibilidad', false);

        $this->actingAs($this->administrador())
            ->postJson('/api/v1/incidencias/'.Incidencia::factory()->enRevision()->create()->id.'/resolver', ['notas_resolucion' => 'Reparado'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'resuelta');
    }

    public function test_ca159_resolver_exige_las_notas_y_una_resuelta_no_se_resuelve_otra_vez(): void
    {
        $abierta = Incidencia::factory()->create();
        $resuelta = Incidencia::factory()->resuelta()->create();
        $tecnico = $this->tecnico();

        $this->actingAs($tecnico)->postJson("/api/v1/incidencias/{$abierta->id}/resolver", [])
            ->assertStatus(422)->assertJsonPath('errors.notas_resolucion.0', 'Indique las notas de la resolución.');

        $this->actingAs($tecnico)->postJson("/api/v1/incidencias/{$resuelta->id}/resolver", ['notas_resolucion' => 'Otra vez'])
            ->assertStatus(422)->assertJsonPath('codigo', 'TRANSICION_INCIDENCIA_INVALIDA');

        $this->assertSame('abierta', $abierta->fresh()->estado->value);
    }

    public function test_ca156_la_incidencia_abierta_deja_al_equipo_no_disponible_y_al_resolverla_vuelve_a_estar_disponible(): void
    {
        $equipo = Equipo::factory()->create();
        $administracion = $this->administrador();
        $consulta = "/api/v1/equipos/{$equipo->id}/disponibilidad?inicio=2026-11-20&fin=2026-11-25";

        $id = $this->actingAs($administracion)->postJson('/api/v1/incidencias', $this->datos($equipo))->assertCreated()->json('data.id');

        $this->actingAs($administracion)->getJson($consulta)
            ->assertOk()
            ->assertJsonPath('data.disponible', false)
            ->assertJsonPath('data.motivos.0.codigo', 'INCIDENCIA_ABIERTA');

        $this->actingAs($administracion)->postJson("/api/v1/incidencias/{$id}/resolver", ['notas_resolucion' => 'Reparado'])->assertOk();

        $this->actingAs($administracion)->getJson($consulta)->assertOk()->assertJsonPath('data.disponible', true);
    }

    public function test_ca157_no_se_puede_reservar_un_equipo_con_incidencia_abierta(): void
    {
        $equipo = Equipo::factory()->create();
        Incidencia::factory()->create(['equipo_id' => $equipo->id]);

        $this->actingAs($this->encargado())
            ->postJson('/api/v1/reservas', $this->datosReservaDirecta(Cliente::factory()->create(), [$equipo->id]))
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'EQUIPO_NO_DISPONIBLE')
            ->assertJsonPath('indisponible.0.motivos.0.codigo', 'INCIDENCIA_ABIERTA');

        $this->assertDatabaseCount('reservas', 0);
    }

    public function test_ca158_un_equipo_con_incidencia_abierta_no_pasa_a_disponible_hasta_resolverla(): void
    {
        $equipo = Equipo::factory()->enMantenimiento()->create();
        $incidencia = Incidencia::factory()->create(['equipo_id' => $equipo->id]);
        $administracion = $this->administrador();

        $this->actingAs($administracion)
            ->patchJson("/api/v1/equipos/{$equipo->id}/estado", ['estado' => 'disponible'])
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'EQUIPO_TIENE_INCIDENCIAS_ABIERTAS')
            ->assertJsonPath('incidencias.0.codigo', $incidencia->codigo);

        $this->actingAs($administracion)->postJson("/api/v1/incidencias/{$incidencia->id}/resolver", ['notas_resolucion' => 'Reparado'])->assertOk();

        $this->actingAs($administracion)
            ->patchJson("/api/v1/equipos/{$equipo->id}/estado", ['estado' => 'disponible'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'disponible');
    }

    public function test_ca160_resolver_la_incidencia_no_habilita_a_un_equipo_danado(): void
    {
        $equipo = Equipo::factory()->danado()->create();
        $incidencia = Incidencia::factory()->create(['equipo_id' => $equipo->id]);

        $this->actingAs($this->tecnico())->postJson("/api/v1/incidencias/{$incidencia->id}/resolver", ['notas_resolucion' => 'Reparado'])->assertOk();

        $this->assertSame('danado', $equipo->fresh()->estado->value);
    }
}
