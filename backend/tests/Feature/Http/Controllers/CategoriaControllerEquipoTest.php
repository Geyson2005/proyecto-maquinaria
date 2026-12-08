<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\CategoriaController;
use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConEquipos;
use Tests\TestCase;

#[CoversClass(CategoriaController::class)]
class CategoriaControllerEquipoTest extends TestCase
{
    use InteractuaConEquipos;
    use RefreshDatabase;

    public function test_ca051_el_listado_de_categorias_muestra_el_numero_real_de_equipos(): void
    {
        $conEquipos = CategoriaEquipo::factory()->create(['nombre' => 'Con equipos']);
        CategoriaEquipo::factory()->create(['nombre' => 'Sin equipos']);
        Equipo::factory()->count(2)->create(['categoria_id' => $conEquipos->id]);

        $respuesta = $this->actingAs($this->administrador())->getJson('/api/v1/categorias')->assertOk();

        $conteos = [];
        foreach ($respuesta->json('data') as $fila) {
            $conteos[$fila['nombre']] = $fila['cantidad_equipos'];
        }

        $this->assertSame(['Con equipos' => 2, 'Sin equipos' => 0], $conteos);
    }

    public function test_ca053_una_categoria_desactivada_no_se_ofrece_para_equipos_nuevos_y_los_existentes_la_conservan(): void
    {
        $administracion = $this->administrador();
        $categoria = CategoriaEquipo::factory()->create();
        $equipo = Equipo::factory()->create(['categoria_id' => $categoria->id]);

        $this->actingAs($administracion)
            ->patchJson("/api/v1/categorias/{$categoria->id}/estado", ['esta_activo' => false])
            ->assertOk()
            ->assertJsonPath('data.esta_activo', false);

        $this->assertSame($categoria->id, $equipo->fresh()->categoria_id);

        $this->actingAs($administracion)
            ->postJson('/api/v1/equipos', $this->datosEquipo($categoria, ['codigo' => 'NUE-001', 'numero_serie' => 'SN-NUEVO']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['categoria_id']);
    }

    public function test_ca060_el_selector_de_categorias_solo_puede_ofrecer_las_activas(): void
    {
        CategoriaEquipo::factory()->create(['nombre' => 'Categoría activa']);
        CategoriaEquipo::factory()->inactivo()->create(['nombre' => 'Categoría inactiva']);

        $respuesta = $this->actingAs($this->administrador())->getJson('/api/v1/categorias?esta_activo=1')->assertOk();

        $this->assertSame(['Categoría activa'], array_column($respuesta->json('data'), 'nombre'));
    }

    public function test_ca055_una_categoria_con_equipos_no_se_puede_eliminar_y_se_sugiere_desactivarla(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        Equipo::factory()->create(['categoria_id' => $categoria->id]);

        $this->actingAs($this->administrador())
            ->deleteJson("/api/v1/categorias/{$categoria->id}")
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'CATEGORIA_EN_USO');

        $this->assertDatabaseHas('categorias_equipos', ['id' => $categoria->id]);
    }
}
