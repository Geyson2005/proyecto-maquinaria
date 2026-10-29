<?php

namespace Tests\Unit\Http\Resources;

use App\Http\Resources\AvailabilityResource;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * Clase bajo prueba: App\Http\Resources\AvailabilityResource
 *
 * Comprueba que devuelve tal cual el resultado que prepara AvailabilityService.
 */
#[CoversClass(AvailabilityResource::class)]
class AvailabilityResourceTest extends TestCase
{
    public function test_ca078_devuelve_el_resultado_preparado_por_el_servicio(): void
    {
        $resultado = [
            'equipment' => ['id' => 7, 'code' => 'EXC-001', 'category' => null, 'status' => 'available'],
            'available' => false,
            'reasons' => [['code' => 'RESERVED', 'label' => 'Reservado', 'from' => '2026-11-10', 'to' => '2026-11-15']],
        ];

        $this->assertSame($resultado, (new AvailabilityResource($resultado))->resolve());
    }
}