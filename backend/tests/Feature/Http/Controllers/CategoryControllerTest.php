<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\EquipmentCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;


class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca051_parcial_lista_categorias_en_orden_alfabetico_con_su_estado(): void
    {
        $admin = User::factory()->admin()->create();
        $z = EquipmentCategory::factory()->create([
            'name' => 'Zanjadoras', 'is_active' => true, 'created_by' => $admin->id,
        ]);
        $e = EquipmentCategory::factory()->create([
            'name' => 'excavadoras', 'is_active' => false, 'created_by' => $admin->id,
        ]);
        $a = EquipmentCategory::factory()->create([
            'name' => 'Andamios', 'is_active' => true, 'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin, 'web')
            ->getJson('/api/v1/categories?per_page=100');

        $response->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Andamios')
            ->assertJsonPath('data.0.is_active', true)
            ->assertJsonPath('data.1.name', 'excavadoras')
            ->assertJsonPath('data.1.is_active', false)
            ->assertJsonPath('data.2.name', 'Zanjadoras')
            ->assertJsonPath('data.2.is_active', true);

        $this->assertSame([$a->id, $e->id, $z->id], array_map('intval', array_column($response->json('data'), 'id')));
    }
}
