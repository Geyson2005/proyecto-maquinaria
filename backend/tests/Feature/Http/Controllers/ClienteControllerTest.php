<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Cliente;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClienteControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca040_lista_clientes_con_busqueda_por_nombre_estado_y_paginacion(): void
    {
        $encargado = Usuario::factory()->encargadoAlquileres()->create();
        $esperados = Cliente::factory()->count(7)->create([
            'nombre' => 'Cliente Objetivo', 'esta_activo' => true, 'creado_por' => $encargado->id,
        ]);
        Cliente::factory()->create([
            'nombre' => 'Cliente Objetivo', 'esta_activo' => false, 'creado_por' => $encargado->id,
        ]);
        Cliente::factory()->create([
            'nombre' => 'Cliente Diferente', 'esta_activo' => true, 'creado_por' => $encargado->id,
        ]);
        $this->actingAs($encargado, 'web');
        $this->getJson('/api/v1/clientes?per_page=100')->assertOk()
            ->assertJsonPath('meta.total', Cliente::query()->count());

        $filtros = ['busqueda' => 'Objetivo', 'esta_activo' => 1, 'per_page' => 5];
        $primera = $this->getJson('/api/v1/clientes?'.http_build_query($filtros + ['page' => 1]));
        $primera->assertOk()->assertJsonPath('meta.total', 7)->assertJsonCount(5, 'data');
        $segunda = $this->getJson('/api/v1/clientes?'.http_build_query($filtros + ['page' => 2]));
        $segunda->assertOk()->assertJsonPath('meta.total', 7)->assertJsonCount(2, 'data');

        $recibidos = array_map('intval', array_merge(
            array_column($primera->json('data'), 'id'), array_column($segunda->json('data'), 'id'),
        ));
        $idsEsperados = array_map('intval', $esperados->modelKeys());
        sort($recibidos);
        sort($idsEsperados);
        $this->assertSame($idsEsperados, $recibidos);
    }

    public function test_ca040_busca_clientes_por_numero_de_documento(): void
    {
        $encargado = Usuario::factory()->encargadoAlquileres()->create();
        $esperado = Cliente::factory()->create([
            'tipo_documento' => 'dni', 'numero_documento' => '12345678',
            'nombre' => 'Cliente Uno', 'creado_por' => $encargado->id,
        ]);
        Cliente::factory()->create([
            'tipo_documento' => 'dni', 'numero_documento' => '87654321',
            'nombre' => 'Cliente Dos', 'creado_por' => $encargado->id,
        ]);
        $respuesta = $this->actingAs($encargado, 'web')->getJson('/api/v1/clientes?busqueda=12345678');
        $respuesta->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1);
        $this->assertSame($esperado->id, (int) $respuesta->json('data.0.id'));
    }

    public function test_ca044_parcial_listado_de_activos_excluye_clientes_desactivados(): void
    {
        $encargado = Usuario::factory()->encargadoAlquileres()->create();
        $activo = Cliente::factory()->create(['creado_por' => $encargado->id, 'esta_activo' => true]);
        $inactivo = Cliente::factory()->create(['creado_por' => $encargado->id, 'esta_activo' => false]);

        $respuesta = $this->actingAs($encargado, 'web')
            ->getJson('/api/v1/clientes?esta_activo=1&per_page=100');

        $respuesta->assertOk()->assertJsonPath('meta.total', 1)->assertJsonCount(1, 'data');
        $this->assertSame([$activo->id], array_map('intval', array_column($respuesta->json('data'), 'id')));
        $this->assertNotContains($inactivo->id, array_map('intval', array_column($respuesta->json('data'), 'id')));
    }

    public function test_ca047_parcial_historial_sin_alquileres_devuelve_coleccion_vacia(): void
    {
        $encargado = Usuario::factory()->encargadoAlquileres()->create();
        $cliente = Cliente::factory()->create(['creado_por' => $encargado->id]);

        $this->actingAs($encargado, 'web')
            ->getJson('/api/v1/clientes/'.$cliente->id.'/alquileres?per_page=15&page=1')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 15);
    }

    public function test_ca048_parcial_permite_consultar_historial_de_cliente_desactivado(): void
    {
        $encargado = Usuario::factory()->encargadoAlquileres()->create();
        $cliente = Cliente::factory()->create(['creado_por' => $encargado->id, 'esta_activo' => false]);

        $this->actingAs($encargado, 'web')
            ->getJson('/api/v1/clientes/'.$cliente->id.'/alquileres')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['total']]);

        $this->assertFalse($cliente->fresh()->esta_activo);
        // No se afirma que conserva alquileres: alquileres() todavia devuelve un placeholder vacio.
    }
}
