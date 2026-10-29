<?php

namespace Tests\Feature\Http\Requests;

use App\Http\Requests\Availability\AvailabilityQueryRequest;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\ValidatesRequestRules;
use Tests\TestCase;

/**
 * Clase bajo prueba: App\Http\Requests\Availability\AvailabilityQueryRequest 
 *
 * Comprueba que la categoría y el equipo filtrados existan.
 */
#[CoversClass(AvailabilityQueryRequest::class)]
class AvailabilityQueryRequestExistenciaTest extends TestCase
{
    use RefreshDatabase;
    use ValidatesRequestRules;

    private const RANGO = ['start' => '2026-11-10', 'end' => '2026-11-15'];

    public function test_ca080_acepta_una_categoria_existente(): void
    {
        $categoria = EquipmentCategory::factory()->create();

        $this->assertSame([], $this->camposInvalidos(AvailabilityQueryRequest::class, array_merge(self::RANGO, ['category_id' => $categoria->id])));
    }

    public function test_ca080_rechaza_una_categoria_inexistente(): void
    {
        $this->assertSame(['category_id'], $this->camposInvalidos(AvailabilityQueryRequest::class, array_merge(self::RANGO, ['category_id' => 999999])));
    }

    public function test_ca080_acepta_un_equipo_existente(): void
    {
        $equipo = Equipment::factory()->create();

        $this->assertSame([], $this->camposInvalidos(AvailabilityQueryRequest::class, array_merge(self::RANGO, ['equipment_id' => $equipo->id])));
    }

    public function test_ca080_rechaza_un_equipo_inexistente(): void
    {
        $this->assertSame(['equipment_id'], $this->camposInvalidos(AvailabilityQueryRequest::class, array_merge(self::RANGO, ['equipment_id' => 999999])));
    }
}