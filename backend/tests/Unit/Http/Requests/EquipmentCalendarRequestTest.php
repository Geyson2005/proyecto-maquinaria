<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Availability\EquipmentCalendarRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidatesRequestRules;
use Tests\TestCase;

/**
 * Clase bajo prueba: App\Http\Requests\Availability\EquipmentCalendarRequest
 *
 * Comprueba que el mes del calendario sea obligatorio y tenga el formato AAAA-MM.
 */
#[CoversClass(EquipmentCalendarRequest::class)]
class EquipmentCalendarRequestTest extends TestCase
{
    use ValidatesRequestRules;

    
    #[DataProvider('meses')]
    public function test_ca086_valida_el_formato_del_mes(array $datos, array $esperados): void
    {
        $this->assertSame($esperados, $this->camposInvalidos(EquipmentCalendarRequest::class, $datos));
    }


    public static function meses(): array
    {
        return [
            'mes válido' => [['month' => '2026-11'], []],
            'sin mes' => [[], ['month']],
            'mes 13' => [['month' => '2026-13'], ['month']],
            'texto' => [['month' => 'noviembre'], ['month']],
            'mes de un dígito' => [['month' => '2026-1'], ['month']],
            'fecha completa' => [['month' => '2026-11-05'], ['month']],
        ];
    }
}