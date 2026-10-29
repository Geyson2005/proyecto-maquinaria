<?php

namespace Tests\Unit\Http\Resources;

use App\Http\Resources\EquipmentResource;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * Clase bajo prueba: App\Http\Resources\EquipmentResource
 *
 * Comprueba los campos que expone la API, el estado efectivo («Reservado») y
 * que la categoría solo aparezca cuando está cargada.
 */

#[CoversClass(EquipmentResource::class)]
class EquipmentResourceTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $atributos
     */
    private function equipo(array $atributos = []): Equipment
    {
        return (new Equipment)->forceFill(array_merge([
            'id' => 7,
            'code' => 'EXC-001',
            'name' => 'Excavadora hidráulica 320',
            'category_id' => 3,
            'brand' => 'Caterpillar',
            'model' => '320 GC',
            'serial_number' => 'CAT320-0001',
            'description' => 'Excavadora de oruga',
            'location' => 'Patio central',
            'status' => 'available',
            'daily_rate' => 950,
            'created_by' => 1,
            'updated_by' => null,
        ], $atributos));
    }

    public function test_ca062_expone_todos_los_datos_del_equipo_y_su_estado_actual(): void
    {
        $datos = (new EquipmentResource($this->equipo()))->resolve();

        $this->assertSame(7, $datos['id']);
        $this->assertSame('EXC-001', $datos['code']);
        $this->assertSame('Caterpillar', $datos['brand']);
        $this->assertSame('320 GC', $datos['model']);
        $this->assertSame('CAT320-0001', $datos['serial_number']);
        $this->assertSame('Patio central', $datos['location']);
        $this->assertSame('950.00', $datos['daily_rate']);
        $this->assertSame('available', $datos['status']);
        $this->assertSame('Disponible', $datos['status_label']);
    }

    public function test_ca071_sin_estado_efectivo_calculado_usa_el_estado_almacenado(): void
    {
        $datos = (new EquipmentResource($this->equipo(['status' => 'maintenance'])))->resolve();

        $this->assertSame('maintenance', $datos['effective_status']);
        $this->assertSame('Mantenimiento', $datos['effective_status_label']);
    }

    public function test_ca071_usa_el_estado_efectivo_reservado_cuando_se_calculo(): void
    {
        $equipo = $this->equipo();
        $equipo->setAttribute('effective_status', 'reserved');

        $datos = (new EquipmentResource($equipo))->resolve();

        $this->assertSame('available', $datos['status']);
        $this->assertSame('reserved', $datos['effective_status']);
        $this->assertSame('Reservado', $datos['effective_status_label']);
    }

    public function test_ca062_la_categoria_solo_se_incluye_cuando_esta_cargada(): void
    {
        $this->assertArrayNotHasKey('category', (new EquipmentResource($this->equipo()))->resolve());

        $equipo = $this->equipo();
        $equipo->setRelation('category', (new EquipmentCategory)->forceFill(['id' => 3, 'name' => 'Excavadoras', 'is_active' => true]));

        $datos = (new EquipmentResource($equipo))->resolve();

        $this->assertSame(['id' => 3, 'name' => 'Excavadoras', 'is_active' => true], $datos['category']);
    }
}