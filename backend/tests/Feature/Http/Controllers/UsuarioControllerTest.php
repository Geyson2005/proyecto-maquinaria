<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsuarioControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca019_lista_usuarios_con_busqueda_filtros_y_paginacion(): void
    {
        $administracion = Usuario::factory()->administrador()->create();
        $esperados = Usuario::factory()->count(7)->create([
            'nombre' => 'Usuario Objetivo', 'rol' => 'encargado_alquileres', 'esta_activo' => true,
        ]);
        Usuario::factory()->create([
            'nombre' => 'Usuario Objetivo', 'rol' => 'encargado_alquileres', 'esta_activo' => false,
        ]);
        Usuario::factory()->create([
            'nombre' => 'Usuario Objetivo', 'rol' => 'tecnico_mantenimiento', 'esta_activo' => true,
        ]);
        Usuario::factory()->create([
            'nombre' => 'Persona Diferente', 'rol' => 'encargado_alquileres', 'esta_activo' => true,
        ]);
        $this->actingAs($administracion, 'web');
        $this->getJson('/api/v1/usuarios?per_page=100')->assertOk()
            ->assertJsonPath('meta.total', Usuario::query()->count())
            ->assertJsonStructure(['data' => ['*' => ['id', 'nombre', 'email', 'rol', 'esta_activo']]]);

        $filtros = ['busqueda' => 'Objetivo', 'rol' => 'encargado_alquileres', 'esta_activo' => 1, 'per_page' => 5];
        $primera = $this->getJson('/api/v1/usuarios?'.http_build_query($filtros + ['page' => 1]));
        $primera->assertOk()->assertJsonPath('meta.total', 7)->assertJsonCount(5, 'data');
        $segunda = $this->getJson('/api/v1/usuarios?'.http_build_query($filtros + ['page' => 2]));
        $segunda->assertOk()->assertJsonPath('meta.total', 7)->assertJsonCount(2, 'data');

        $recibidos = array_map('intval', array_merge(
            array_column($primera->json('data'), 'id'), array_column($segunda->json('data'), 'id'),
        ));
        $idsEsperados = array_map('intval', $esperados->modelKeys());
        sort($recibidos);
        sort($idsEsperados);
        $this->assertSame($idsEsperados, $recibidos);
    }
}
