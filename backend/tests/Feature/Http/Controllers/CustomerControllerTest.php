<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca040_lista_clientes_con_busqueda_por_nombre_estado_y_paginacion(): void
    {
        $manager = User::factory()->rentalManager()->create();
        $esperados = Customer::factory()->count(7)->create([
            'name' => 'Cliente Objetivo', 'is_active' => true, 'created_by' => $manager->id,
        ]);
        Customer::factory()->create([
            'name' => 'Cliente Objetivo', 'is_active' => false, 'created_by' => $manager->id,
        ]);
        Customer::factory()->create([
            'name' => 'Cliente Diferente', 'is_active' => true, 'created_by' => $manager->id,
        ]);
        $this->actingAs($manager, 'web');
        $this->getJson('/api/v1/customers?per_page=100')->assertOk()
            ->assertJsonPath('meta.total', Customer::query()->count());

        $filtros = ['search' => 'Objetivo', 'is_active' => 1, 'per_page' => 5];
        $primera = $this->getJson('/api/v1/customers?'.http_build_query($filtros + ['page' => 1]));
        $primera->assertOk()->assertJsonPath('meta.total', 7)->assertJsonCount(5, 'data');
        $segunda = $this->getJson('/api/v1/customers?'.http_build_query($filtros + ['page' => 2]));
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
        $manager = User::factory()->rentalManager()->create();
        $esperado = Customer::factory()->create([
            'document_type' => 'dni', 'document_number' => '12345678',
            'name' => 'Cliente Uno', 'created_by' => $manager->id,
        ]);
        Customer::factory()->create([
            'document_type' => 'dni', 'document_number' => '87654321',
            'name' => 'Cliente Dos', 'created_by' => $manager->id,
        ]);
        $response = $this->actingAs($manager, 'web')->getJson('/api/v1/customers?search=12345678');
        $response->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1);
        $this->assertSame($esperado->id, (int) $response->json('data.0.id'));
    }

    public function test_ca044_parcial_listado_de_activos_excluye_clientes_desactivados(): void
    {
        $manager = User::factory()->rentalManager()->create();
        $active = Customer::factory()->create(['created_by' => $manager->id, 'is_active' => true]);
        $inactive = Customer::factory()->create(['created_by' => $manager->id, 'is_active' => false]);

        $response = $this->actingAs($manager, 'web')
            ->getJson('/api/v1/customers?is_active=1&per_page=100');

        $response->assertOk()->assertJsonPath('meta.total', 1)->assertJsonCount(1, 'data');
        $this->assertSame([$active->id], array_map('intval', array_column($response->json('data'), 'id')));
        $this->assertNotContains($inactive->id, array_map('intval', array_column($response->json('data'), 'id')));
    }

    public function test_ca047_parcial_historial_sin_alquileres_devuelve_coleccion_vacia(): void
    {
        $manager = User::factory()->rentalManager()->create();
        $customer = Customer::factory()->create(['created_by' => $manager->id]);

        $this->actingAs($manager, 'web')
            ->getJson('/api/v1/customers/'.$customer->id.'/rentals?per_page=15&page=1')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 15);
    }

    public function test_ca048_parcial_permite_consultar_historial_de_cliente_desactivado(): void
    {
        $manager = User::factory()->rentalManager()->create();
        $customer = Customer::factory()->create(['created_by' => $manager->id, 'is_active' => false]);

        $this->actingAs($manager, 'web')
            ->getJson('/api/v1/customers/'.$customer->id.'/rentals')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['total']]);

        $this->assertFalse($customer->fresh()->is_active);
        // No se afirma que conserva alquileres: rentals() todavia devuelve un placeholder vacio.
    }
}
