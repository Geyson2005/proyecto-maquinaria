<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Availability\EquipoDisponibilidadSolicitud;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(EquipoDisponibilidadSolicitud::class)]
class EquipoDisponibilidadSolicitudTest extends TestCase
{
    use ValidaReglasSolicitudes;

    #[DataProvider('consultas')]
    public function test_ca080_valida_solo_el_rango_de_fechas(array $datos, array $esperados): void
    {
        $this->assertEqualsCanonicalizing($esperados, $this->camposInvalidos(EquipoDisponibilidadSolicitud::class, $datos));
    }

    public static function consultas(): array
    {
        return [
            'rango válido' => [['inicio' => '2026-11-10', 'fin' => '2026-11-15'], []],
            'ignora los filtros de listado' => [['inicio' => '2026-11-10', 'fin' => '2026-11-15', 'per_page' => 999, 'disponibilidad' => 'x'], []],
            'falta la fecha final' => [['inicio' => '2026-11-10'], ['fin']],
            'fecha final anterior a la inicial' => [['inicio' => '2026-11-15', 'fin' => '2026-11-10'], ['fin']],
        ];
    }

    public function test_ca079_respeta_el_rango_maximo_configurado(): void
    {
        config(['maquinaria.maximo_dias_rango_disponibilidad' => 10]);

        $this->assertEqualsCanonicalizing(['fin'], $this->camposInvalidos(EquipoDisponibilidadSolicitud::class, ['inicio' => '2026-11-01', 'fin' => '2026-11-30']));
    }
}
