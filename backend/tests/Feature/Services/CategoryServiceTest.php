<?php

namespace Tests\Feature\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\AuditLog;
use App\Models\EquipmentCategory;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Categories\CategoryService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\Support\FailingAuditService;
use Tests\TestCase;


class CategoryServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private CategoryService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->service = $this->app->make(CategoryService::class);
    }

    public function test_ca049_crea_categoria_activa_con_su_creador_y_auditoria(): void
    {
        $category = $this->service->create(['name' => 'Excavadoras', 'description' => 'Equipos de excavación'], $this->admin);

        $this->assertTrue($category->is_active);
        $this->assertSame($this->admin->id, $category->created_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'category.created', 'entity_id' => $category->id]);
    }

    public function test_ca050_rechaza_nombre_duplicado_sin_distinguir_mayusculas_mediante_la_base_de_datos(): void
    {
        $this->service->create(['name' => 'Excavadoras'], $this->admin);

        try {
            $this->service->create(['name' => 'EXCAVADORAS'], $this->admin);

            $this->fail('Debía rechazarse el nombre duplicado.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('name', $e->errors());
        }

        $this->assertDatabaseCount('equipment_categories', 1);
    }

    public function test_ca052_actualizacion_audita_el_cambio_y_registra_al_editor(): void
    {
        $category = $this->service->create(['name' => 'Nombre Viejo'], $this->admin);

        $this->service->update($category, ['name' => 'Nombre Nuevo'], $this->admin);

        $this->assertSame($this->admin->id, $category->fresh()->updated_by);

        $log = AuditLog::query()->where('action', 'category.updated')->firstOrFail();
        $this->assertEquals(['name' => 'Nombre Viejo'], $log->old_values);
        $this->assertEquals(['name' => 'Nombre Nuevo'], $log->new_values);
    }

    public function test_ca053_ca054_cambia_el_estado_de_la_categoria_y_registra_auditoria(): void
    {
        $category = $this->service->create(['name' => 'Andamios'], $this->admin);

        $this->service->setActive($category, false, $this->admin);

        $this->assertFalse($category->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'category.deactivated', 'entity_id' => $category->id]);

        $this->service->setActive($category, true, $this->admin);

        $this->assertTrue($category->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'category.activated', 'entity_id' => $category->id]);
    }
    

    public function test_ca055_rechaza_eliminar_una_categoria_en_uso(): void
    {
        $category = $this->service->create(['name' => 'En uso'], $this->admin);

        
        Schema::create('tmp_category_usage', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('equipment_categories')->restrictOnDelete();
        });
        DB::table('tmp_category_usage')->insert(['category_id' => $category->id]);

        try {
            $this->service->delete($category, $this->admin);

            $this->fail('Debía rechazarse la eliminación de una categoría en uso.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('CATEGORY_IN_USE', $e->render()->getData(true)['code']);
        }

        $this->assertDatabaseHas('equipment_categories', ['id' => $category->id]);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'category.deleted']);
    }

    public function test_ca056_elimina_categoria_sin_uso_y_conserva_sus_datos_en_auditoria(): void
    {
        $category = $this->service->create(['name' => 'Temporal'], $this->admin);

        $this->service->delete($category, $this->admin);

        $this->assertDatabaseMissing('equipment_categories', ['id' => $category->id]);

        $log = AuditLog::query()->where('action', 'category.deleted')->firstOrFail();
        $this->assertSame('Temporal', $log->old_values['name']);
    }



}