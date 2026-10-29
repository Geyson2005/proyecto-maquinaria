<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Equipment\ListEquipmentHistoryRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidatesRequestRules;
use Tests\TestCase;

/**
 * Clase bajo prueba: App\Http\Requests\Equipment\ListEquipmentHistoryRequest
 *
 * Comprueba los filtros del historial: tipo de movimiento y rango de fechas.
 */
#[CoversClass(ListEquipmentHistoryRequest::class)]
class ListEquipmentHistoryRequestTest extends TestCase
{
    use ValidatesRequestRules;

    
    #[DataProvider('filtros')]
    public function test_ca090_valida_los_filtros_del_historial(array $datos, array $esperados): void
    {
        $this->assertSame($esperados, $this->camposInvalidos(ListEquipmentHistoryRequest::class, $datos));
    }

    
    public static function filtros(): array
    {
        return [
            'sin filtros' => [[], []],
            'tipo válido' => [['type' => 'status_change'], []],
            'rango válido' => [['from' => '2026-11-01', 'to' => '2026-11-30'], []],
            'tipo desconocido' => [['type' => 'compra'], ['type']],
            'fin antes del inicio' => [['from' => '2026-11-10', 'to' => '2026-11-01'], ['to']],
            'formato de fecha inválido' => [['from' => '10-11-2026'], ['from']],
        ];
    }
}