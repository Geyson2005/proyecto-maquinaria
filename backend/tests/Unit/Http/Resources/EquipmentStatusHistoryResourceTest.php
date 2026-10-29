<?php

namespace Tests\Unit\Http\Resources;

use App\Http\Resources\EquipmentStatusHistoryResource;
use App\Models\EquipmentStatusHistory;
use App\Models\User;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * Clase bajo prueba: App\Http\Resources\EquipmentStatusHistoryResource
 *
 * Comprueba el contrato de un evento del historial: tipo, fecha, título, detalle y actor.
 */
#[CoversClass(EquipmentStatusHistoryResource::class)]
class EquipmentStatusHistoryResourceTest extends TestCase
{

    private function evento(array $atributos = []): EquipmentStatusHistory
    {
        return (new EquipmentStatusHistory)->forceFill(array_merge([
            'id' => 1,
            'equipment_id' => 7,
            'from_status' => null,
            'to_status' => 'available',
            'reason' => 'Registro inicial del equipo',
            'changed_by' => 2,
            'created_at' => '2026-11-05 10:00:00',
        ], $atributos));
    }

    public function test_ca087_el_estado_inicial_tiene_titulo_sin_origen_y_el_tipo_de_cambio_de_estado(): void
    {
        $datos = (new EquipmentStatusHistoryResource($this->evento()))->resolve();

        $this->assertSame('status_change', $datos['type']);
        $this->assertSame('Estado inicial: Disponible', $datos['title']);
        $this->assertNull($datos['from_status']);
        $this->assertSame('available', $datos['to_status']);
        $this->assertIsString($datos['occurred_at']);
    }

    public function test_ca087_un_cambio_de_estado_muestra_el_origen_y_el_destino(): void
    {
        $datos = (new EquipmentStatusHistoryResource(
            $this->evento(['from_status' => 'available', 'to_status' => 'maintenance']),
        ))->resolve();

        $this->assertSame('Cambio de estado: Disponible → Mantenimiento', $datos['title']);
    }

    public function test_ca075_el_detalle_es_el_motivo_del_cambio(): void
    {
        $datos = (new EquipmentStatusHistoryResource($this->evento(['reason' => 'Cambio de aceite'])))->resolve();

        $this->assertSame('Cambio de aceite', $datos['detail']);
    }

    public function test_ca075_el_actor_solo_aparece_cuando_esta_cargado(): void
    {
        $this->assertArrayNotHasKey('actor', (new EquipmentStatusHistoryResource($this->evento()))->resolve());

        $evento = $this->evento();
        $evento->setRelation('changer', (new User)->forceFill(['id' => 2, 'name' => 'Ana Admin']));

        $this->assertSame(['id' => 2, 'name' => 'Ana Admin'], (new EquipmentStatusHistoryResource($evento))->resolve()['actor']);
    }
}