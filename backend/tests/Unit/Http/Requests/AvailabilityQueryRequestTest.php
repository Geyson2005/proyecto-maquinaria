<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Availability\AvailabilityQueryRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidatesRequestRules;
use Tests\TestCase;


#[CoversClass(AvailabilityQueryRequest::class)]
class AvailabilityQueryRequestTest extends TestCase
{
    use ValidatesRequestRules;

    
    #[DataProvider('consultas')]
    public function test_ca077_ca079_valida_el_rango_y_los_filtros_de_la_consulta(array $datos, array $esperados): void
    {
        $this->assertSame($esperados, $this->camposInvalidos(AvailabilityQueryRequest::class, $datos));
    }


    public static function consultas(): array
    {
        $rango = ['start' => '2026-11-10', 'end' => '2026-11-15'];

        return [
            'rango válido' => [$rango, []],
            'un solo día' => [['start' => '2026-11-10', 'end' => '2026-11-10'], []],
            'sin datos' => [[], ['end', 'start']],
            'falta la fecha inicial' => [['end' => '2026-11-15'], ['start']],
            'falta la fecha final' => [['start' => '2026-11-10'], ['end']],
            'formato de fecha inválido' => [['start' => '10/11/2026', 'end' => '15/11/2026'], ['end', 'start']],
            'fecha final anterior a la inicial' => [['start' => '2026-11-15', 'end' => '2026-11-10'], ['end']],
            'más de 100 por página' => [array_merge($rango, ['per_page' => 101]), ['per_page']],
            'disponibilidad desconocida' => [array_merge($rango, ['availability' => 'quizas']), ['availability']],
            'disponibilidad válida' => [array_merge($rango, ['availability' => 'unavailable']), []],
        ];
    }

    public function test_ca079_un_rango_que_excede_el_maximo_configurado_se_rechaza_con_un_mensaje_claro(): void
    {
        config(['maquinaria.availability_max_range_days' => 30]);

        $errores = $this->erroresDe(AvailabilityQueryRequest::class, ['start' => '2026-11-01', 'end' => '2026-12-01']);

        $this->assertSame(['El rango de fechas no puede superar los 30 días.'], $errores['end']);
    }

    public function test_ca079_un_rango_justo_en_el_limite_configurado_se_acepta(): void
    {
        config(['maquinaria.availability_max_range_days' => 30]);

        $this->assertSame([], $this->camposInvalidos(AvailabilityQueryRequest::class, ['start' => '2026-11-01', 'end' => '2026-11-30']));
    }
}