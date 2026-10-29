<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\CategoryController;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractsWithEquipment;
use Tests\TestCase;



#[CoversClass(CategoryController::class)]
class CategoryControllerEquipoTest extends TestCase
{
    use InteractsWithEquipment;
    use RefreshDatabase;

    public function test_ca051_el_listado_de_categorias_muestra_el_numero_real_de_equipos(): void
    {
        $conEquipos = EquipmentCategory::factory()->create(['name' => 'Con equipos']);
        EquipmentCategory::factory()->create(['name' => 'Sin equipos']);
        Equipment::factory()->count(2)->create(['category_id' => $conEquipos->id]);

        $respuesta = $this->actingAs($this->admin())->getJson('/api/v1/categories')->assertOk();

        $conteos = [];
        foreach ($respuesta->json('data') as $fila) {
            $conteos[$fila['name']] = $fila['equipment_count'];
        }

        $this->assertSame(['Con equipos' => 2, 'Sin equipos' => 0], $conteos);
    }

    public function test_ca053_una_categoria_desactivada_no_se_ofrece_para_equipos_nuevos_y_los_existentes_la_conservan(): void
    {
        $admin = $this->admin();
        $categoria = EquipmentCategory::factory()->create();
        $equipo = Equipment::factory()->create(['category_id' => $categoria->id]);

        $this->actingAs($admin)
            ->patchJson("/api/v1/categories/{$categoria->id}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertSame($categoria->id, $equipo->fresh()->category_id);

        $this->actingAs($admin)
            ->postJson('/api/v1/equipment', $this->datosEquipo($categoria, ['code' => 'NUE-001', 'serial_number' => 'SN-NUEVO']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category_id']);
    }

    public function test_ca060_el_selector_de_categorias_solo_puede_ofrecer_las_activas(): void
    {
        EquipmentCategory::factory()->create(['name' => 'Categoría activa']);
        EquipmentCategory::factory()->inactive()->create(['name' => 'Categoría inactiva']);

        $respuesta = $this->actingAs($this->admin())->getJson('/api/v1/categories?is_active=1')->assertOk();

        $this->assertSame(['Categoría activa'], array_column($respuesta->json('data'), 'name'));
    }

    public function test_ca055_una_categoria_con_equipos_no_se_puede_eliminar_y_se_sugiere_desactivarla(): void
    {
        $categoria = EquipmentCategory::factory()->create();
        Equipment::factory()->create(['category_id' => $categoria->id]);

        $this->actingAs($this->admin())
            ->deleteJson("/api/v1/categories/{$categoria->id}")
            ->assertStatus(409)
            ->assertJsonPath('code', 'CATEGORY_IN_USE');

        $this->assertDatabaseHas('equipment_categories', ['id' => $categoria->id]);
    }
}