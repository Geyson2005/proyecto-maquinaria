<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\EquipoController;
use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use App\Models\HistorialEstadoEquipo;
use App\Models\RegistroAuditoria;
use App\Services\Equipment\ServicioEquipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConEquipos;
use Tests\TestCase;

#[CoversClass(EquipoController::class)]
class EquipoControllerTest extends TestCase
{
    use InteractuaConEquipos;
    use RefreshDatabase;

    public function test_la_busqueda_admite_el_parametro_en_espanol_y_el_anterior(): void
    {
        Equipo::factory()->create(['nombre' => 'Mezcladora de prueba']);
        Equipo::factory()->create(['nombre' => 'Generador de prueba']);
        $this->actingAs($this->administrador());
        $actual = $this->getJson('/api/v1/equipos?busqueda=Mezcladora')->assertOk()->assertJsonCount(1, 'data');
        $anterior = $this->getJson('/api/v1/equipos?search=Mezcladora')->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame($actual->json('data'), $anterior->json('data'));
    }

    public function test_ca061_el_listado_es_paginado_e_incluye_la_categoria(): void
    {
        Equipo::factory()->count(5)->create();

        $this->actingAs($this->administrador())
            ->getJson('/api/v1/equipos?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 5)
            ->assertJsonStructure(['data' => [['id', 'codigo', 'nombre', 'estado', 'estado_efectivo', 'categoria' => ['id', 'nombre']]]]);
    }

    public function test_ca061_el_listado_se_filtra_por_categoria_estado_y_texto(): void
    {
        $excavadoras = CategoriaEquipo::factory()->create(['nombre' => 'Excavadoras']);
        $andamios = CategoriaEquipo::factory()->create(['nombre' => 'Andamios']);

        Equipo::factory()->create(['codigo' => 'EXC-001', 'nombre' => 'Excavadora grande', 'marca' => 'Caterpillar', 'categoria_id' => $excavadoras->id]);
        Equipo::factory()->enMantenimiento()->create(['codigo' => 'EXC-002', 'nombre' => 'Excavadora chica', 'marca' => 'Komatsu', 'categoria_id' => $excavadoras->id]);
        Equipo::factory()->create(['codigo' => 'AND-001', 'nombre' => 'Andamio tubular', 'marca' => 'Layher', 'categoria_id' => $andamios->id]);

        $administracion = $this->administrador();

        $this->actingAs($administracion)->getJson("/api/v1/equipos?categoria_id={$andamios->id}")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.codigo', 'AND-001');

        $this->actingAs($administracion)->getJson('/api/v1/equipos?estado=mantenimiento')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.codigo', 'EXC-002');

        $this->actingAs($administracion)->getJson('/api/v1/equipos?busqueda=chica')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.codigo', 'EXC-002');

        $this->actingAs($administracion)->getJson('/api/v1/equipos?busqueda=layher')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.codigo', 'AND-001');

        $this->actingAs($administracion)->getJson("/api/v1/equipos?categoria_id={$excavadoras->id}&busqueda=exc-001")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.codigo', 'EXC-001');
    }

    public function test_ca061_los_tres_roles_internos_consultan_pero_el_asistente_no(): void
    {
        Equipo::factory()->create();

        foreach ([$this->administrador(), $this->encargado(), $this->tecnico()] as $usuario) {
            $this->actingAs($usuario)->getJson('/api/v1/equipos')->assertOk();
        }

        $this->actingAs($this->asistente())->getJson('/api/v1/equipos')->assertForbidden();
    }

    public function test_ca061_los_filtros_y_la_paginacion_invalidos_se_rechazan(): void
    {
        $administracion = $this->administrador();

        $this->actingAs($administracion)->getJson('/api/v1/equipos?estado=roto')->assertStatus(422)->assertJsonValidationErrors(['estado']);
        $this->actingAs($administracion)->getJson('/api/v1/equipos?per_page=101')->assertStatus(422)->assertJsonValidationErrors(['per_page']);
        $this->actingAs($administracion)->getJson('/api/v1/equipos?categoria_id=abc')->assertStatus(422)->assertJsonValidationErrors(['categoria_id']);
    }

    public function test_ca071_el_listado_presenta_como_reservado_al_equipo_con_reserva_que_cubre_hoy(): void
    {
        $this->fijarHoy('2026-11-12');
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'reserva');

        $this->actingAs($this->administrador())
            ->getJson('/api/v1/equipos')
            ->assertOk()
            ->assertJsonPath('data.0.estado', 'disponible')
            ->assertJsonPath('data.0.estado_efectivo', 'reservado');
    }

    public function test_ca062_la_ficha_muestra_todos_los_datos_y_el_estado_actual(): void
    {
        $categoria = CategoriaEquipo::factory()->create(['nombre' => 'Excavadoras']);
        $equipo = Equipo::factory()->create([
            'codigo' => 'EXC-001', 'nombre' => 'Excavadora hidráulica 320', 'categoria_id' => $categoria->id,
            'marca' => 'Caterpillar', 'modelo' => '320 GC', 'numero_serie' => 'CAT320-0001',
            'descripcion' => 'Excavadora de oruga', 'ubicacion' => 'Patio central', 'tarifa_diaria' => 950,
        ]);

        $this->actingAs($this->administrador())
            ->getJson("/api/v1/equipos/{$equipo->id}")
            ->assertOk()
            ->assertJsonPath('data.codigo', 'EXC-001')
            ->assertJsonPath('data.categoria.nombre', 'Excavadoras')
            ->assertJsonPath('data.marca', 'Caterpillar')
            ->assertJsonPath('data.modelo', '320 GC')
            ->assertJsonPath('data.numero_serie', 'CAT320-0001')
            ->assertJsonPath('data.descripcion', 'Excavadora de oruga')
            ->assertJsonPath('data.ubicacion', 'Patio central')
            ->assertJsonPath('data.tarifa_diaria', '950.00')
            ->assertJsonPath('data.estado', 'disponible')
            ->assertJsonPath('data.estado_efectivo', 'disponible');
    }

    public function test_ca062_los_roles_internos_ven_la_ficha_y_un_equipo_inexistente_responde_404(): void
    {
        $equipo = Equipo::factory()->create();

        foreach ([$this->encargado(), $this->tecnico()] as $usuario) {
            $this->actingAs($usuario)->getJson("/api/v1/equipos/{$equipo->id}")->assertOk();
        }

        $this->actingAs($this->administrador())
            ->getJson('/api/v1/equipos/999999')
            ->assertNotFound()
            ->assertJsonPath('codigo', 'NOT_FOUND');
    }

    public function test_ca071_la_ficha_presenta_como_reservado_al_equipo_con_reserva_que_cubre_hoy(): void
    {
        $this->fijarHoy('2026-11-12');
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'reserva');

        $this->actingAs($this->administrador())
            ->getJson("/api/v1/equipos/{$equipo->id}")
            ->assertOk()
            ->assertJsonPath('data.estado', 'disponible')
            ->assertJsonPath('data.estado_efectivo', 'reservado')
            ->assertJsonPath('data.etiqueta_estado_efectivo', 'Reservado');

        $this->assertSame('disponible', $equipo->fresh()->estado->value);
    }

    public function test_ca071_solo_se_presenta_reservado_cuando_la_reserva_cubre_la_fecha_consultada(): void
    {
        $this->fijarHoy('2026-11-12');
        $administracion = $this->administrador();

        $futura = Equipo::factory()->create();
        $this->bloquear($futura, '2026-11-20', '2026-11-25', 'reserva');
        $terminada = Equipo::factory()->create();
        $this->bloquear($terminada, '2026-11-05', '2026-11-08', 'reserva');
        $liberada = Equipo::factory()->create();
        $this->bloquear($liberada, '2026-11-10', '2026-11-15', 'reserva', liberado: true);

        foreach ([$futura, $terminada, $liberada] as $equipo) {
            $this->actingAs($administracion)
                ->getJson("/api/v1/equipos/{$equipo->id}")
                ->assertOk()
                ->assertJsonPath('data.estado_efectivo', 'disponible');
        }
    }

    public function test_ca071_solo_un_equipo_fisicamente_disponible_se_presenta_como_reservado(): void
    {
        $this->fijarHoy('2026-11-12');
        $equipo = Equipo::factory()->enMantenimiento()->create();
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'reserva');

        $this->actingAs($this->administrador())
            ->getJson("/api/v1/equipos/{$equipo->id}")
            ->assertOk()
            ->assertJsonPath('data.estado_efectivo', 'mantenimiento');
    }

    public function test_ca057_el_alta_crea_el_equipo_disponible_con_su_estado_inicial_en_el_historial(): void
    {
        $administracion = $this->administrador();
        $categoria = CategoriaEquipo::factory()->create();

        $this->actingAs($administracion)
            ->postJson('/api/v1/equipos', $this->datosEquipo($categoria))
            ->assertCreated()
            ->assertJsonPath('data.codigo', 'EXC-001')
            ->assertJsonPath('data.estado', 'disponible')
            ->assertJsonPath('data.etiqueta_estado', 'Disponible')
            ->assertJsonPath('data.categoria.id', $categoria->id)
            ->assertJsonPath('data.creado_por', $administracion->id);

        $equipo = Equipo::query()->where('codigo', 'EXC-001')->firstOrFail();
        $historial = HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->sole();

        $this->assertNull($historial->estado_anterior);
        $this->assertSame('disponible', $historial->estado_nuevo->value);
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'equipo.creado', 'entidad_id' => $equipo->id, 'usuario_id' => $administracion->id]);
    }

    public function test_ca057_version02_el_alta_crea_el_equipo_disponible_con_su_estado_inicial_en_el_historial(): void
    {
        $administracion = $this->administrador();
        $categoria = CategoriaEquipo::factory()->create();

        $this->actingAs($administracion)
            ->postJson('/api/v1/equipos', $this->datosEquipo($categoria, ['codigo' => 'PAL-001']))
            ->assertCreated()
            ->assertJsonPath('data.codigo', 'PAL-001')
            ->assertJsonPath('data.estado', 'disponible')
            ->assertJsonPath('data.etiqueta_estado', 'Disponible')
            ->assertJsonPath('data.categoria.id', $categoria->id)
            ->assertJsonPath('data.creado_por', $administracion->id);

        $equipo = Equipo::query()->where('codigo', 'PAL-001')->firstOrFail();
        $historial = HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->sole();

        $this->assertNull($historial->estado_anterior);
        $this->assertSame('disponible', $historial->estado_nuevo->value);
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'equipo.creado', 'entidad_id' => $equipo->id, 'usuario_id' => $administracion->id]);
    }

    public function test_ca057_el_codigo_se_normaliza_a_mayusculas(): void
    {
        $this->actingAs($this->administrador())
            ->postJson('/api/v1/equipos', $this->datosEquipo(null, ['codigo' => ' exc-777 ']))
            ->assertCreated()
            ->assertJsonPath('data.codigo', 'EXC-777');
    }

    public function test_ca057_solo_el_administrador_registra_equipos(): void
    {
        $datos = $this->datosEquipo();

        $this->actingAs($this->encargado())->postJson('/api/v1/equipos', $datos)->assertForbidden();
        $this->actingAs($this->tecnico())->postJson('/api/v1/equipos', $datos)->assertForbidden();

        $this->assertDatabaseCount('equipos', 0);
    }

    public function test_ca057_los_datos_obligatorios_se_validan(): void
    {
        $this->actingAs($this->administrador())
            ->postJson('/api/v1/equipos', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['codigo', 'nombre', 'categoria_id', 'marca', 'modelo', 'ubicacion']);
    }

    public function test_ca058_un_codigo_duplicado_se_rechaza_con_un_mensaje_claro(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        Equipo::factory()->create(['codigo' => 'EXC-001', 'categoria_id' => $categoria->id]);

        $this->actingAs($this->administrador())
            ->postJson('/api/v1/equipos', $this->datosEquipo($categoria, ['codigo' => 'exc-001', 'numero_serie' => 'OTRA-1']))
            ->assertStatus(422)
            ->assertJsonPath('errors.codigo.0', 'Ya existe un equipo con ese código.');

        $this->assertDatabaseCount('equipos', 1);
    }

    public function test_ca059_una_serie_duplicada_se_rechaza_sin_distinguir_mayusculas(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        Equipo::factory()->create(['numero_serie' => 'CAT320-0001', 'categoria_id' => $categoria->id]);

        $this->actingAs($this->administrador())
            ->postJson('/api/v1/equipos', $this->datosEquipo($categoria, ['codigo' => 'EXC-002', 'numero_serie' => 'cat320-0001']))
            ->assertStatus(422)
            ->assertJsonPath('errors.numero_serie.0', 'Ya existe un equipo con ese número de serie.');

        $this->assertDatabaseCount('equipos', 1);
    }

    public function test_ca059_la_serie_es_opcional_y_varios_equipos_pueden_no_tenerla(): void
    {
        $administracion = $this->administrador();
        $categoria = CategoriaEquipo::factory()->create();

        $this->actingAs($administracion)
            ->postJson('/api/v1/equipos', $this->datosEquipo($categoria, ['codigo' => 'HER-001', 'numero_serie' => null]))
            ->assertCreated()
            ->assertJsonPath('data.numero_serie', null);

        $this->actingAs($administracion)
            ->postJson('/api/v1/equipos', $this->datosEquipo($categoria, ['codigo' => 'HER-002', 'numero_serie' => '']))
            ->assertCreated()
            ->assertJsonPath('data.numero_serie', null);

        $this->assertDatabaseCount('equipos', 2);
    }

    public function test_ca060_una_categoria_inactiva_se_rechaza_en_el_alta(): void
    {
        $inactiva = CategoriaEquipo::factory()->inactivo()->create();

        $this->actingAs($this->administrador())
            ->postJson('/api/v1/equipos', $this->datosEquipo($inactiva))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['categoria_id']);

        $this->assertDatabaseCount('equipos', 0);
    }

    public function test_ca063_version02_la_edicion_actualiza_los_datos_y_audita_los_valores_anterior_y_nuevo(): void
    {
        $administracion = $this->administrador();
        $categoria = CategoriaEquipo::factory()->create();
        $equipo = Equipo::factory()->create([
            'codigo' => 'PAL-001', 'nombre' => 'Pala', 'ubicacion' => 'Patio norte',
            'categoria_id' => $categoria->id, 'numero_serie' => 'SN-1',
        ]);

        $this->actingAs($administracion)
            ->putJson("/api/v1/equipos/{$equipo->id}", $this->datosEquipo($categoria, ['nombre' => 'Pala de construcción', 'ubicacion' => 'Patio sur', 'numero_serie' => 'SN-1']))
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Pala de construcción')
            ->assertJsonPath('data.actualizado_por', $administracion->id);

        $registro = RegistroAuditoria::query()->where('accion', 'equipo.actualizado')->firstOrFail();

        $this->assertSame('Pala', $registro->valores_anteriores['nombre']);
        $this->assertSame('Pala de construcción', $registro->valores_nuevos['nombre']);
        $this->assertSame('Patio norte', $registro->valores_anteriores['ubicacion']);
        $this->assertSame('Patio sur', $registro->valores_nuevos['ubicacion']);
    }

    public function test_ca063_el_estado_no_cambia_con_la_edicion_aunque_se_envie(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        $equipo = Equipo::factory()->create(['codigo' => 'EXC-001', 'categoria_id' => $categoria->id, 'numero_serie' => 'SN-1']);

        $this->actingAs($this->administrador())
            ->putJson("/api/v1/equipos/{$equipo->id}", $this->datosEquipo($categoria, ['numero_serie' => 'SN-1', 'estado' => 'mantenimiento']))
            ->assertOk()
            ->assertJsonPath('data.estado', 'disponible');

        $this->assertSame('disponible', $equipo->fresh()->estado->value);
        $this->assertSame(0, HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->count());
    }

    public function test_ca063_solo_el_administrador_modifica_equipos(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        $equipo = Equipo::factory()->create(['codigo' => 'EXC-001', 'categoria_id' => $categoria->id]);
        $datos = $this->datosEquipo($categoria, ['nombre' => 'Intento de cambio']);

        $this->actingAs($this->encargado())->putJson("/api/v1/equipos/{$equipo->id}", $datos)->assertForbidden();
        $this->actingAs($this->tecnico())->putJson("/api/v1/equipos/{$equipo->id}", $datos)->assertForbidden();

        $this->assertNotSame('Intento de cambio', $equipo->fresh()->nombre);
    }

    public function test_ca063_puede_conservar_su_propio_codigo_pero_no_tomar_el_de_otro_equipo(): void
    {
        $administracion = $this->administrador();
        $categoria = CategoriaEquipo::factory()->create();
        $primero = Equipo::factory()->create(['codigo' => 'EXC-001', 'categoria_id' => $categoria->id, 'numero_serie' => 'SN-1']);
        Equipo::factory()->create(['codigo' => 'EXC-002', 'categoria_id' => $categoria->id, 'numero_serie' => 'SN-2']);

        $this->actingAs($administracion)
            ->putJson("/api/v1/equipos/{$primero->id}", $this->datosEquipo($categoria, ['codigo' => 'EXC-001', 'numero_serie' => 'SN-1']))
            ->assertOk();

        $this->actingAs($administracion)
            ->putJson("/api/v1/equipos/{$primero->id}", $this->datosEquipo($categoria, ['codigo' => 'exc-002', 'numero_serie' => 'SN-1']))
            ->assertStatus(422)
            ->assertJsonPath('errors.codigo.0', 'Ya existe un equipo con ese código.');

        $this->assertSame('EXC-001', $primero->fresh()->codigo);
    }

    public function test_ca063_guardar_sin_cambios_no_genera_auditoria(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        $equipo = $this->app->make(ServicioEquipo::class)->crear($this->datosEquipo($categoria), $this->administrador());

        $this->actingAs($this->administrador())
            ->putJson("/api/v1/equipos/{$equipo->id}", $this->datosEquipo($categoria))
            ->assertOk();

        $this->assertDatabaseMissing('registros_auditoria', ['accion' => 'equipo.actualizado']);
        $this->assertNull($equipo->fresh()->actualizado_por);
    }
}
