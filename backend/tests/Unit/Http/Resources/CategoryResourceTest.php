<?php

namespace Tests\Unit\Http\Resources;

use App\Http\Resources\CategoryResource;
use App\Models\EquipmentCategory;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

// Comprueba los campos de la categoría y que use el conteo de equipos ya cargado

#[CoversClass(CategoryResource::class)]
class CategoryResourceTest extends TestCase
{
    public function test_ca051_usa_el_conteo_de_equipos_cargado_en_el_listado(): void
    {
        $categoria = (new EquipmentCategory)->forceFill([
            'id' => 1, 'name' => 'Excavadoras', 'description' => null, 'is_active' => true, 'equipment_count' => 4,
        ]);

        $datos = (new CategoryResource($categoria))->resolve();

        $this->assertSame(4, $datos['equipment_count']);
    }

    public function test_expone_los_campos_de_la_categoria(): void
    {
        $categoria = (new EquipmentCategory)->forceFill([
            'id' => 1, 'name' => 'Excavadoras', 'description' => 'Equipos de excavación', 'is_active' => false, 'equipment_count' => 0,
        ]);

        $datos = (new CategoryResource($categoria))->resolve();

        $this->assertSame('Excavadoras', $datos['name']);
        $this->assertSame('Equipos de excavación', $datos['description']);
        $this->assertFalse($datos['is_active']);
    }
}