<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Equipment\ListEquipmentRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidatesRequestRules;
use Tests\TestCase;

/**
 * Clase bajo prueba: App\Http\Requests\Equipment\ListEquipmentRequest
 *
 * Comprueba las reglas de los filtros del listado de equipos: categoría, estado y paginación.
 */
#[CoversClass(ListEquipmentRequest::class)]
class ListEquipmentRequestTest extends TestCase
{
    use ValidatesRequestRules;

    
    #[DataProvider('filtros')]
    public function test_ca061_valida_los_filtros_del_listado_de_equipos(array $datos, array $esperados): void
    {
        $this->assertSame($esperados, $this->camposInvalidos(ListEquipmentRequest::class, $datos));
    }

    
    public static function filtros(): array
    {
        return [
            'sin filtros' => [[], []],
            'estado válido' => [['status' => 'maintenance', 'category_id' => 3, 'search' => 'exc'], []],
            'estado desconocido' => [['status' => 'roto'], ['status']],
            'categoría no numérica' => [['category_id' => 'abc'], ['category_id']],
            'categoría cero' => [['category_id' => 0], ['category_id']],
            'más de 100 por página' => [['per_page' => 101], ['per_page']],
        ];
    }
}