<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\CategoriaEquipo;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoriaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca051_parcial_lista_categorias_en_orden_alfabetico_con_su_estado(): void
    {
        $administracion = Usuario::factory()->administrador()->create();
        $z = CategoriaEquipo::factory()->create([
            'nombre' => 'Zanjadoras', 'esta_activo' => true, 'creado_por' => $administracion->id,
        ]);
        $e = CategoriaEquipo::factory()->create([
            'nombre' => 'excavadoras', 'esta_activo' => false, 'creado_por' => $administracion->id,
        ]);
        $a = CategoriaEquipo::factory()->create([
            'nombre' => 'Andamios', 'esta_activo' => true, 'creado_por' => $administracion->id,
        ]);

        $respuesta = $this->actingAs($administracion, 'web')
            ->getJson('/api/v1/categorias?per_page=100');

        $respuesta->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.nombre', 'Andamios')
            ->assertJsonPath('data.0.esta_activo', true)
            ->assertJsonPath('data.1.nombre', 'excavadoras')
            ->assertJsonPath('data.1.esta_activo', false)
            ->assertJsonPath('data.2.nombre', 'Zanjadoras')
            ->assertJsonPath('data.2.esta_activo', true);

        $this->assertSame([$a->id, $e->id, $z->id], array_map('intval', array_column($respuesta->json('data'), 'id')));
    }
}
