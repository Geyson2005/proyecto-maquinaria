<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\EquipmentStatusHistory;
use App\Services\Equipment\EquipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractsWithEquipment;
use Tests\TestCase;
use App\Http\Controllers\Api\V1\EquipmentController;


#[CoversClass(EquipmentController::class)]
class EquipmentControllerTest extends TestCase
{
    use InteractsWithEquipment;
    use RefreshDatabase;

    public function test_ca061_el_listado_es_paginado_e_incluye_la_categoria(): void
    {
        Equipment::factory()->count(5)->create();

        $this->actingAs($this->admin())
            ->getJson('/api/v1/equipment?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 5)
            ->assertJsonStructure(['data' => [['id', 'code', 'name', 'status', 'effective_status', 'category' => ['id', 'name']]]]);
    }

    public function test_ca061_el_listado_se_filtra_por_categoria_estado_y_texto(): void
    {
        $excavadoras = EquipmentCategory::factory()->create(['name' => 'Excavadoras']);
        $andamios = EquipmentCategory::factory()->create(['name' => 'Andamios']);

        Equipment::factory()->create(['code' => 'EXC-001', 'name' => 'Excavadora grande', 'brand' => 'Caterpillar', 'category_id' => $excavadoras->id]);
        Equipment::factory()->inMaintenance()->create(['code' => 'EXC-002', 'name' => 'Excavadora chica', 'brand' => 'Komatsu', 'category_id' => $excavadoras->id]);
        Equipment::factory()->create(['code' => 'AND-001', 'name' => 'Andamio tubular', 'brand' => 'Layher', 'category_id' => $andamios->id]);

        $admin = $this->admin();

        $this->actingAs($admin)->getJson("/api/v1/equipment?category_id={$andamios->id}")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'AND-001');

        $this->actingAs($admin)->getJson('/api/v1/equipment?status=maintenance')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'EXC-002');

        $this->actingAs($admin)->getJson('/api/v1/equipment?search=chica')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'EXC-002');

        $this->actingAs($admin)->getJson('/api/v1/equipment?search=layher')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'AND-001');

        $this->actingAs($admin)->getJson("/api/v1/equipment?category_id={$excavadoras->id}&search=exc-001")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'EXC-001');
    }

    public function test_ca061_los_tres_roles_internos_consultan_pero_el_asistente_no(): void
    {
        Equipment::factory()->create();

        foreach ([$this->admin(), $this->encargado(), $this->tecnico()] as $usuario) {
            $this->actingAs($usuario)->getJson('/api/v1/equipment')->assertOk();
        }

        $this->actingAs($this->asistente())->getJson('/api/v1/equipment')->assertForbidden();
    }

    public function test_ca061_los_filtros_y_la_paginacion_invalidos_se_rechazan(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->getJson('/api/v1/equipment?status=roto')->assertStatus(422)->assertJsonValidationErrors(['status']);
        $this->actingAs($admin)->getJson('/api/v1/equipment?per_page=101')->assertStatus(422)->assertJsonValidationErrors(['per_page']);
        $this->actingAs($admin)->getJson('/api/v1/equipment?category_id=abc')->assertStatus(422)->assertJsonValidationErrors(['category_id']);
    }

    public function test_ca071_el_listado_presenta_como_reservado_al_equipo_con_reserva_que_cubre_hoy(): void
    {
        $this->fijarHoy('2026-11-12');
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'reserva');

        $this->actingAs($this->admin())
            ->getJson('/api/v1/equipment')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'available')
            ->assertJsonPath('data.0.effective_status', 'reserved');
    }

    public function test_ca062_la_ficha_muestra_todos_los_datos_y_el_estado_actual(): void
    {
        $categoria = EquipmentCategory::factory()->create(['name' => 'Excavadoras']);
        $equipo = Equipment::factory()->create([
            'code' => 'EXC-001', 'name' => 'Excavadora hidráulica 320', 'category_id' => $categoria->id,
            'brand' => 'Caterpillar', 'model' => '320 GC', 'serial_number' => 'CAT320-0001',
            'description' => 'Excavadora de oruga', 'location' => 'Patio central', 'daily_rate' => 950,
        ]);

        $this->actingAs($this->admin())
            ->getJson("/api/v1/equipment/{$equipo->id}")
            ->assertOk()
            ->assertJsonPath('data.code', 'EXC-001')
            ->assertJsonPath('data.category.name', 'Excavadoras')
            ->assertJsonPath('data.brand', 'Caterpillar')
            ->assertJsonPath('data.model', '320 GC')
            ->assertJsonPath('data.serial_number', 'CAT320-0001')
            ->assertJsonPath('data.description', 'Excavadora de oruga')
            ->assertJsonPath('data.location', 'Patio central')
            ->assertJsonPath('data.daily_rate', '950.00')
            ->assertJsonPath('data.status', 'available')
            ->assertJsonPath('data.effective_status', 'available');
    }

    public function test_ca062_los_roles_internos_ven_la_ficha_y_un_equipo_inexistente_responde_404(): void
    {
        $equipo = Equipment::factory()->create();

        foreach ([$this->encargado(), $this->tecnico()] as $usuario) {
            $this->actingAs($usuario)->getJson("/api/v1/equipment/{$equipo->id}")->assertOk();
        }

        $this->actingAs($this->admin())
            ->getJson('/api/v1/equipment/999999')
            ->assertNotFound()
            ->assertJsonPath('code', 'NOT_FOUND');
    }

    public function test_ca071_la_ficha_presenta_como_reservado_al_equipo_con_reserva_que_cubre_hoy(): void
    {
        $this->fijarHoy('2026-11-12');
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'reserva');

        $this->actingAs($this->admin())
            ->getJson("/api/v1/equipment/{$equipo->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'available')
            ->assertJsonPath('data.effective_status', 'reserved')
            ->assertJsonPath('data.effective_status_label', 'Reservado');

        $this->assertSame('available', $equipo->fresh()->status->value);
    }

    public function test_ca071_solo_se_presenta_reservado_cuando_la_reserva_cubre_la_fecha_consultada(): void
    {
        $this->fijarHoy('2026-11-12');
        $admin = $this->admin();

        $futura = Equipment::factory()->create();
        $this->bloquear($futura, '2026-11-20', '2026-11-25', 'reserva');
        $terminada = Equipment::factory()->create();
        $this->bloquear($terminada, '2026-11-05', '2026-11-08', 'reserva');
        $liberada = Equipment::factory()->create();
        $this->bloquear($liberada, '2026-11-10', '2026-11-15', 'reserva', liberado: true);

        foreach ([$futura, $terminada, $liberada] as $equipo) {
            $this->actingAs($admin)
                ->getJson("/api/v1/equipment/{$equipo->id}")
                ->assertOk()
                ->assertJsonPath('data.effective_status', 'available');
        }
    }

    public function test_ca071_solo_un_equipo_fisicamente_disponible_se_presenta_como_reservado(): void
    {
        $this->fijarHoy('2026-11-12');
        $equipo = Equipment::factory()->inMaintenance()->create();
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'reserva');

        $this->actingAs($this->admin())
            ->getJson("/api/v1/equipment/{$equipo->id}")
            ->assertOk()
            ->assertJsonPath('data.effective_status', 'maintenance');
    }

    public function test_ca057_el_alta_crea_el_equipo_disponible_con_su_estado_inicial_en_el_historial(): void
    {
        $admin = $this->admin();
        $categoria = EquipmentCategory::factory()->create();

        $this->actingAs($admin)
            ->postJson('/api/v1/equipment', $this->datosEquipo($categoria))
            ->assertCreated()
            ->assertJsonPath('data.code', 'EXC-001')
            ->assertJsonPath('data.status', 'available')
            ->assertJsonPath('data.status_label', 'Disponible')
            ->assertJsonPath('data.category.id', $categoria->id)
            ->assertJsonPath('data.created_by', $admin->id);

        $equipo = Equipment::query()->where('code', 'EXC-001')->firstOrFail();
        $historial = EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->sole();

        $this->assertNull($historial->from_status);
        $this->assertSame('available', $historial->to_status->value);
        $this->assertDatabaseHas('audit_logs', ['action' => 'equipment.created', 'entity_id' => $equipo->id, 'user_id' => $admin->id]);
    }

    public function test_ca057_version02_el_alta_crea_el_equipo_disponible_con_su_estado_inicial_en_el_historial(): void
    {
        $admin = $this->admin();
        $categoria = EquipmentCategory::factory()->create();

        $this->actingAs($admin)
            ->postJson('/api/v1/equipment', $this->datosEquipo($categoria, ['code' => 'PAL-001']))
            ->assertCreated()
            ->assertJsonPath('data.code', 'PAL-001')
            ->assertJsonPath('data.status', 'available')
            ->assertJsonPath('data.status_label', 'Disponible')
            ->assertJsonPath('data.category.id', $categoria->id)
            ->assertJsonPath('data.created_by', $admin->id);

        $equipo = Equipment::query()->where('code', 'PAL-001')->firstOrFail();
        $historial = EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->sole();

        $this->assertNull($historial->from_status);
        $this->assertSame('available', $historial->to_status->value);
        $this->assertDatabaseHas('audit_logs', ['action' => 'equipment.created', 'entity_id' => $equipo->id, 'user_id' => $admin->id]);
    }



    public function test_ca057_el_codigo_se_normaliza_a_mayusculas(): void
    {
        $this->actingAs($this->admin())
            ->postJson('/api/v1/equipment', $this->datosEquipo(null, ['code' => ' exc-777 ']))
            ->assertCreated()
            ->assertJsonPath('data.code', 'EXC-777');
    }

    public function test_ca057_solo_el_administrador_registra_equipos(): void
    {
        $datos = $this->datosEquipo();

        $this->actingAs($this->encargado())->postJson('/api/v1/equipment', $datos)->assertForbidden();
        $this->actingAs($this->tecnico())->postJson('/api/v1/equipment', $datos)->assertForbidden();

        $this->assertDatabaseCount('equipment', 0);
    }


    public function test_ca057_los_datos_obligatorios_se_validan(): void
    {
        $this->actingAs($this->admin())
            ->postJson('/api/v1/equipment', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code', 'name', 'category_id', 'brand', 'model', 'location']);
    }

    public function test_ca058_un_codigo_duplicado_se_rechaza_con_un_mensaje_claro(): void
    {
        $categoria = EquipmentCategory::factory()->create();
        Equipment::factory()->create(['code' => 'EXC-001', 'category_id' => $categoria->id]);

        $this->actingAs($this->admin())
            ->postJson('/api/v1/equipment', $this->datosEquipo($categoria, ['code' => 'exc-001', 'serial_number' => 'OTRA-1']))
            ->assertStatus(422)
            ->assertJsonPath('errors.code.0', 'Ya existe un equipo con ese código.');

        $this->assertDatabaseCount('equipment', 1);
    }

    public function test_ca059_una_serie_duplicada_se_rechaza_sin_distinguir_mayusculas(): void
    {
        $categoria = EquipmentCategory::factory()->create();
        Equipment::factory()->create(['serial_number' => 'CAT320-0001', 'category_id' => $categoria->id]);

        $this->actingAs($this->admin())
            ->postJson('/api/v1/equipment', $this->datosEquipo($categoria, ['code' => 'EXC-002', 'serial_number' => 'cat320-0001']))
            ->assertStatus(422)
            ->assertJsonPath('errors.serial_number.0', 'Ya existe un equipo con ese número de serie.');

        $this->assertDatabaseCount('equipment', 1);
    }

    public function test_ca059_la_serie_es_opcional_y_varios_equipos_pueden_no_tenerla(): void
    {
        $admin = $this->admin();
        $categoria = EquipmentCategory::factory()->create();

        $this->actingAs($admin)
            ->postJson('/api/v1/equipment', $this->datosEquipo($categoria, ['code' => 'HER-001', 'serial_number' => null]))
            ->assertCreated()
            ->assertJsonPath('data.serial_number', null);

        $this->actingAs($admin)
            ->postJson('/api/v1/equipment', $this->datosEquipo($categoria, ['code' => 'HER-002', 'serial_number' => '']))
            ->assertCreated()
            ->assertJsonPath('data.serial_number', null);

        $this->assertDatabaseCount('equipment', 2);
    }

    public function test_ca060_una_categoria_inactiva_se_rechaza_en_el_alta(): void
    {
        $inactiva = EquipmentCategory::factory()->inactive()->create();

        $this->actingAs($this->admin())
            ->postJson('/api/v1/equipment', $this->datosEquipo($inactiva))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category_id']);

        $this->assertDatabaseCount('equipment', 0);
    }

    public function test_ca063_la_edicion_actualiza_los_datos_y_audita_los_valores_anterior_y_nuevo(): void
    {
        $admin = $this->admin();
        $categoria = EquipmentCategory::factory()->create();
        $equipo = Equipment::factory()->create([
            'code' => 'EXC-001', 'name' => 'Nombre anterior', 'location' => 'Patio norte',
            'category_id' => $categoria->id, 'serial_number' => 'SN-1',
        ]);

        $this->actingAs($admin)
            ->putJson("/api/v1/equipment/{$equipo->id}", $this->datosEquipo($categoria, ['name' => 'Nombre nuevo', 'location' => 'Patio central', 'serial_number' => 'SN-1']))
            ->assertOk()
            ->assertJsonPath('data.name', 'Nombre nuevo')
            ->assertJsonPath('data.updated_by', $admin->id);

        $registro = AuditLog::query()->where('action', 'equipment.updated')->firstOrFail();

        $this->assertSame('Nombre anterior', $registro->old_values['name']);
        $this->assertSame('Nombre nuevo', $registro->new_values['name']);
        $this->assertSame('Patio norte', $registro->old_values['location']);
        $this->assertSame('Patio central', $registro->new_values['location']);
    }

    public function test_ca063_version02_la_edicion_actualiza_los_datos_y_audita_los_valores_anterior_y_nuevo(): void
    {
        $admin = $this->admin();
        $categoria = EquipmentCategory::factory()->create();
        $equipo = Equipment::factory()->create([
            'code' => 'PAL-001', 'name' => 'Pala', 'location' => 'Patio norte',
            'category_id' => $categoria->id, 'serial_number' => 'SN-1',
        ]);

        $this->actingAs($admin)
            ->putJson("/api/v1/equipment/{$equipo->id}", $this->datosEquipo($categoria, ['name' => 'Pala de construcción', 'location' => 'Patio sur', 'serial_number' => 'SN-1']))
            ->assertOk()
            ->assertJsonPath('data.name', 'Pala de construcción')
            ->assertJsonPath('data.updated_by', $admin->id);

        $registro = AuditLog::query()->where('action', 'equipment.updated')->firstOrFail();

        $this->assertSame('Pala', $registro->old_values['name']);
        $this->assertSame('Pala de construcción', $registro->new_values['name']);
        $this->assertSame('Patio norte', $registro->old_values['location']);
        $this->assertSame('Patio sur', $registro->new_values['location']);
    }

    public function test_ca063_el_estado_no_cambia_con_la_edicion_aunque_se_envie(): void
    {
        $categoria = EquipmentCategory::factory()->create();
        $equipo = Equipment::factory()->create(['code' => 'EXC-001', 'category_id' => $categoria->id, 'serial_number' => 'SN-1']);

        $this->actingAs($this->admin())
            ->putJson("/api/v1/equipment/{$equipo->id}", $this->datosEquipo($categoria, ['serial_number' => 'SN-1', 'status' => 'maintenance']))
            ->assertOk()
            ->assertJsonPath('data.status', 'available');

        $this->assertSame('available', $equipo->fresh()->status->value);
        $this->assertSame(0, EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->count());
    }

    public function test_ca063_solo_el_administrador_modifica_equipos(): void
    {
        $categoria = EquipmentCategory::factory()->create();
        $equipo = Equipment::factory()->create(['code' => 'EXC-001', 'category_id' => $categoria->id]);
        $datos = $this->datosEquipo($categoria, ['name' => 'Intento de cambio']);

        $this->actingAs($this->encargado())->putJson("/api/v1/equipment/{$equipo->id}", $datos)->assertForbidden();
        $this->actingAs($this->tecnico())->putJson("/api/v1/equipment/{$equipo->id}", $datos)->assertForbidden();

        $this->assertNotSame('Intento de cambio', $equipo->fresh()->name);
    }

    public function test_ca063_puede_conservar_su_propio_codigo_pero_no_tomar_el_de_otro_equipo(): void
    {
        $admin = $this->admin();
        $categoria = EquipmentCategory::factory()->create();
        $primero = Equipment::factory()->create(['code' => 'EXC-001', 'category_id' => $categoria->id, 'serial_number' => 'SN-1']);
        Equipment::factory()->create(['code' => 'EXC-002', 'category_id' => $categoria->id, 'serial_number' => 'SN-2']);

        $this->actingAs($admin)
            ->putJson("/api/v1/equipment/{$primero->id}", $this->datosEquipo($categoria, ['code' => 'EXC-001', 'serial_number' => 'SN-1']))
            ->assertOk();

        $this->actingAs($admin)
            ->putJson("/api/v1/equipment/{$primero->id}", $this->datosEquipo($categoria, ['code' => 'exc-002', 'serial_number' => 'SN-1']))
            ->assertStatus(422)
            ->assertJsonPath('errors.code.0', 'Ya existe un equipo con ese código.');

        $this->assertSame('EXC-001', $primero->fresh()->code);
    }

    public function test_ca063_guardar_sin_cambios_no_genera_auditoria(): void
    {
        $categoria = EquipmentCategory::factory()->create();
        $equipo = $this->app->make(EquipmentService::class)->create($this->datosEquipo($categoria), $this->admin());

        $this->actingAs($this->admin())
            ->putJson("/api/v1/equipment/{$equipo->id}", $this->datosEquipo($categoria))
            ->assertOk();

        $this->assertDatabaseMissing('audit_logs', ['action' => 'equipment.updated']);
        $this->assertNull($equipo->fresh()->updated_by);
    }
}