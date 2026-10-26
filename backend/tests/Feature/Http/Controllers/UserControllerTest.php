<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca019_lista_usuarios_con_busqueda_filtros_y_paginacion(): void
    {
        $admin = User::factory()->admin()->create();
        $esperados = User::factory()->count(7)->create([
            'name' => 'Usuario Objetivo', 'role' => 'rental_manager', 'is_active' => true,
        ]);
        User::factory()->create([
            'name' => 'Usuario Objetivo', 'role' => 'rental_manager', 'is_active' => false,
        ]);
        User::factory()->create([
            'name' => 'Usuario Objetivo', 'role' => 'maintenance_technician', 'is_active' => true,
        ]);
        User::factory()->create([
            'name' => 'Persona Diferente', 'role' => 'rental_manager', 'is_active' => true,
        ]);
        $this->actingAs($admin, 'web');
        $this->getJson('/api/v1/users?per_page=100')->assertOk()
            ->assertJsonPath('meta.total', User::query()->count())
            ->assertJsonStructure(['data' => ['*' => ['id', 'name', 'email', 'role', 'is_active']]]);

        $filtros = ['search' => 'Objetivo', 'role' => 'rental_manager', 'is_active' => 1, 'per_page' => 5];
        $primera = $this->getJson('/api/v1/users?'.http_build_query($filtros + ['page' => 1]));
        $primera->assertOk()->assertJsonPath('meta.total', 7)->assertJsonCount(5, 'data');
        $segunda = $this->getJson('/api/v1/users?'.http_build_query($filtros + ['page' => 2]));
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
