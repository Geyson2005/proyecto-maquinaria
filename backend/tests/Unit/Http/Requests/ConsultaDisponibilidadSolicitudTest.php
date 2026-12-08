<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Availability\ConsultaDisponibilidadSolicitud;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(ConsultaDisponibilidadSolicitud::class)]
class ConsultaDisponibilidadSolicitudTest extends TestCase
{
    use ValidaReglasSolicitudes;

    #[DataProvider('consultas')]
    public function test_ca077_ca079_valida_el_rango_y_los_filtros_de_la_consulta(array $datos, array $esperados): void
    {
        $this->assertEqualsCanonicalizing($esperados, $this->camposInvalidos(ConsultaDisponibilidadSolicitud::class, $datos));
    }

    public static function consultas(): array
    {
        $rango = ['inicio' => '2026-11-10', 'fin' => '2026-11-15'];

        return [
            'rango válido' => [$rango, []],
            'un solo día' => [['inicio' => '2026-11-10', 'fin' => '2026-11-10'], []],
            'sin datos' => [[], ['fin', 'inicio']],
            'falta la fecha inicial' => [['fin' => '2026-11-15'], ['inicio']],
            'falta la fecha final' => [['inicio' => '2026-11-10'], ['fin']],
            'formato de fecha inválido' => [['inicio' => '10/11/2026', 'fin' => '15/11/2026'], ['fin', 'inicio']],
            'fecha final anterior a la inicial' => [['inicio' => '2026-11-15', 'fin' => '2026-11-10'], ['fin']],
            'más de 100 por página' => [array_merge($rango, ['per_page' => 101]), ['per_page']],
            'disponibilidad desconocida' => [array_merge($rango, ['disponibilidad' => 'quizas']), ['disponibilidad']],
            'disponibilidad válida' => [array_merge($rango, ['disponibilidad' => 'indisponible']), []],
        ];
    }

    public function test_ca079_un_rango_que_excede_el_maximo_configurado_se_rechaza_con_un_mensaje_claro(): void
    {
        config(['maquinaria.maximo_dias_rango_disponibilidad' => 30]);

        $errores = $this->erroresDe(ConsultaDisponibilidadSolicitud::class, ['inicio' => '2026-11-01', 'fin' => '2026-12-01']);

        $this->assertSame(['El rango de fechas no puede superar los 30 días.'], $errores['fin']);
    }

    public function test_ca079_un_rango_justo_en_el_limite_configurado_se_acepta(): void
    {
        config(['maquinaria.maximo_dias_rango_disponibilidad' => 30]);

        $this->assertEqualsCanonicalizing([], $this->camposInvalidos(ConsultaDisponibilidadSolicitud::class, ['inicio' => '2026-11-01', 'fin' => '2026-11-30']));
    }
}
