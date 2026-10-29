<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Availability\EquipmentAvailabilityRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidatesRequestRules;
use Tests\TestCase;


#[CoversClass(EquipmentAvailabilityRequest::class)]
class EquipmentAvailabilityRequestTest extends TestCase
{
    use ValidatesRequestRules;

    
    #[DataProvider('consultas')]
    public function test_ca080_valida_solo_el_rango_de_fechas(array $datos, array $esperados): void
    {
        $this->assertSame($esperados, $this->camposInvalidos(EquipmentAvailabilityRequest::class, $datos));
    }

    
    public static function consultas(): array
    {
        return [
            'rango válido' => [['start' => '2026-11-10', 'end' => '2026-11-15'], []],
            'ignora los filtros de listado' => [['start' => '2026-11-10', 'end' => '2026-11-15', 'per_page' => 999, 'availability' => 'x'], []],
            'falta la fecha final' => [['start' => '2026-11-10'], ['end']],
            'fecha final anterior a la inicial' => [['start' => '2026-11-15', 'end' => '2026-11-10'], ['end']],
        ];
    }

    public function test_ca079_respeta_el_rango_maximo_configurado(): void
    {
        config(['maquinaria.availability_max_range_days' => 10]);

        $this->assertSame(['end'], $this->camposInvalidos(EquipmentAvailabilityRequest::class, ['start' => '2026-11-01', 'end' => '2026-11-30']));
    }
}