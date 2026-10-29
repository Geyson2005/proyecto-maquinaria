<?php

namespace Tests\Feature\Services\Equipment;

use App\Enums\EquipmentStatus;
use App\Models\AuditLog;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\EquipmentStatusHistory;
use App\Services\Audit\AuditService;
use App\Services\Equipment\EquipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Tests\Support\FailingAuditService;
use Tests\Support\InteractsWithEquipment;
use Tests\TestCase;


#[CoversClass(EquipmentService::class)]
class EquipmentServiceTest extends TestCase
{
    use InteractsWithEquipment;
    use RefreshDatabase;

    private EquipmentService $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->servicio = $this->app->make(EquipmentService::class);
    }

    public function test_ca057_crear_deja_el_equipo_disponible_con_su_creador_y_su_estado_inicial_en_el_historial(): void
    {
        $admin = $this->admin();

        $equipo = $this->servicio->create($this->datosEquipo(), $admin);

        $this->assertSame(EquipmentStatus::Available, $equipo->fresh()->status);
        $this->assertSame($admin->id, $equipo->created_by);

        $historial = EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->sole();
        $this->assertNull($historial->from_status);
        $this->assertSame(EquipmentStatus::Available, $historial->to_status);
        $this->assertSame($admin->id, $historial->changed_by);
    }

    public function test_ca057_crear_normaliza_el_codigo_a_mayusculas_y_la_serie_vacia_a_nula(): void
    {
        $equipo = $this->servicio->create($this->datosEquipo(null, ['code' => ' exc-777 ', 'serial_number' => '  ']), $this->admin());

        $this->assertSame('EXC-777', $equipo->code);
        $this->assertNull($equipo->fresh()->serial_number);
    }

    public function test_ca057_crear_audita_los_valores_del_equipo(): void
    {
        $equipo = $this->servicio->create($this->datosEquipo(), $this->admin());

        $registro = AuditLog::query()->where('action', 'equipment.created')->firstOrFail();

        $this->assertSame($equipo->id, $registro->entity_id);
        $this->assertSame('EXC-001', $registro->new_values['code']);
        $this->assertSame('available', $registro->new_values['status']);
    }

    public function test_ca060_crear_rechaza_una_categoria_inactiva(): void
    {
        $inactiva = EquipmentCategory::factory()->inactive()->create();

        try {
            $this->servicio->create($this->datosEquipo($inactiva), $this->admin());

            $this->fail('Debía rechazarse la categoría inactiva.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('category_id', $e->errors());
        }

        $this->assertDatabaseCount('equipment', 0);
    }

    public function test_ca060_crear_rechaza_una_categoria_inexistente(): void
    {
        try {
            $this->servicio->create($this->datosEquipo(null, ['category_id' => 999999]), $this->admin());

            $this->fail('Debía rechazarse la categoría inexistente.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('category_id', $e->errors());
        }
    }

    public function test_ca058_crear_rechaza_el_codigo_duplicado_desde_la_base_de_datos(): void
    {
        $categoria = EquipmentCategory::factory()->create();
        $this->servicio->create($this->datosEquipo($categoria, ['serial_number' => 'SN-A']), $this->admin());

        try {
            $this->servicio->create($this->datosEquipo($categoria, ['code' => 'exc-001', 'serial_number' => 'SN-B']), $this->admin());

            $this->fail('Debía rechazarse el código duplicado.');
        } catch (ValidationException $e) {
            $this->assertSame(['Ya existe un equipo con ese código.'], $e->errors()['code']);
        }

        $this->assertDatabaseCount('equipment', 1);
    }

    public function test_ca059_crear_rechaza_la_serie_duplicada_desde_la_base_de_datos(): void
    {
        $categoria = EquipmentCategory::factory()->create();
        $this->servicio->create($this->datosEquipo($categoria, ['code' => 'EXC-001', 'serial_number' => 'SN-A']), $this->admin());

        try {
            $this->servicio->create($this->datosEquipo($categoria, ['code' => 'EXC-002', 'serial_number' => 'sn-a']), $this->admin());

            $this->fail('Debía rechazarse la serie duplicada.');
        } catch (ValidationException $e) {
            $this->assertSame(['Ya existe un equipo con ese número de serie.'], $e->errors()['serial_number']);
        }

        $this->assertDatabaseCount('equipment', 1);
    }

    public function test_ca057_crear_es_atomico_si_falla_la_auditoria(): void
    {
        $this->app->bind(AuditService::class, FailingAuditService::class);
        $servicio = $this->app->make(EquipmentService::class);

        try {
            $servicio->create($this->datosEquipo(), $this->admin());

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertSame(0, Equipment::query()->count());
            $this->assertSame(0, EquipmentStatusHistory::query()->count());
        }
    }

    public function test_ca063_actualizar_modifica_los_datos_audita_y_registra_quien_edita(): void
    {
        $admin = $this->admin();
        $categoria = EquipmentCategory::factory()->create();
        $equipo = $this->servicio->create($this->datosEquipo($categoria, ['location' => 'Patio norte']), $admin);
        $editor = $this->admin();

        $this->servicio->update($equipo, $this->datosEquipo($categoria, ['location' => 'Patio central', 'name' => 'Nombre nuevo']), $editor);

        $this->assertSame($editor->id, $equipo->fresh()->updated_by);

        $registro = AuditLog::query()->where('action', 'equipment.updated')->firstOrFail();
        $this->assertSame('Patio norte', $registro->old_values['location']);
        $this->assertSame('Patio central', $registro->new_values['location']);
        $this->assertSame('Nombre nuevo', $registro->new_values['name']);
    }

    public function test_ca063_actualizar_sin_cambios_no_audita_ni_registra_editor(): void
    {
        $categoria = EquipmentCategory::factory()->create();
        $equipo = $this->servicio->create($this->datosEquipo($categoria), $this->admin());

        $this->servicio->update($equipo, $this->datosEquipo($categoria), $this->admin());

        $this->assertDatabaseMissing('audit_logs', ['action' => 'equipment.updated']);
        $this->assertNull($equipo->fresh()->updated_by);
    }

    public function test_ca063_actualizar_nunca_cambia_el_estado_aunque_venga_en_los_datos(): void
    {
        $categoria = EquipmentCategory::factory()->create();
        $equipo = $this->servicio->create($this->datosEquipo($categoria), $this->admin());

        $this->servicio->update($equipo, $this->datosEquipo($categoria, ['status' => 'maintenance']), $this->admin());

        $this->assertSame(EquipmentStatus::Available, $equipo->fresh()->status);
        $this->assertSame(1, EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->count());
    }

    public function test_ca060_actualizar_conserva_una_categoria_desactivada_pero_no_permite_cambiar_a_otra_inactiva(): void
    {
        $categoria = EquipmentCategory::factory()->create();
        $equipo = $this->servicio->create($this->datosEquipo($categoria), $this->admin());
        $categoria->forceFill(['is_active' => false])->save();

        $this->servicio->update($equipo, $this->datosEquipo($categoria, ['name' => 'Nombre nuevo']), $this->admin());
        $this->assertSame('Nombre nuevo', $equipo->fresh()->name);

        $otraInactiva = EquipmentCategory::factory()->inactive()->create();

        try {
            $this->servicio->update($equipo, $this->datosEquipo($otraInactiva), $this->admin());

            $this->fail('Debía rechazarse la categoría inactiva.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('category_id', $e->errors());
        }

        $this->assertSame($categoria->id, $equipo->fresh()->category_id);
    }

    public function test_ca058_actualizar_rechaza_el_codigo_de_otro_equipo_desde_la_base_de_datos(): void
    {
        $categoria = EquipmentCategory::factory()->create();
        $primero = $this->servicio->create($this->datosEquipo($categoria, ['code' => 'EXC-001', 'serial_number' => 'SN-1']), $this->admin());
        $this->servicio->create($this->datosEquipo($categoria, ['code' => 'EXC-002', 'serial_number' => 'SN-2']), $this->admin());

        try {
            $this->servicio->update($primero, $this->datosEquipo($categoria, ['code' => 'exc-002', 'serial_number' => 'SN-1']), $this->admin());

            $this->fail('Debía rechazarse el código duplicado.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('code', $e->errors());
        }

        $this->assertSame('EXC-001', $primero->fresh()->code);
    }

    public function test_ca063_actualizar_es_atomico_si_falla_la_auditoria(): void
    {
        $categoria = EquipmentCategory::factory()->create();
        $equipo = $this->servicio->create($this->datosEquipo($categoria, ['name' => 'Nombre original']), $this->admin());

        $this->app->bind(AuditService::class, FailingAuditService::class);
        $servicio = $this->app->make(EquipmentService::class);

        try {
            $servicio->update($equipo, $this->datosEquipo($categoria, ['name' => 'Nombre nuevo']), $this->admin());

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertSame('Nombre original', $equipo->fresh()->name);
        }
    }
}