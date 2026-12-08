<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Availability\EquipoCalendarioSolicitud;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(EquipoCalendarioSolicitud::class)]
class EquipoCalendarioSolicitudTest extends TestCase
{
    use ValidaReglasSolicitudes;

    #[DataProvider('meses')]
    public function test_ca086_valida_el_formato_del_mes(array $datos, array $esperados): void
    {
        $this->assertEqualsCanonicalizing($esperados, $this->camposInvalidos(EquipoCalendarioSolicitud::class, $datos));
    }

    public static function meses(): array
    {
        return [
            'mes válido' => [['mes' => '2026-11'], []],
            'sin mes' => [[], ['mes']],
            'mes 13' => [['mes' => '2026-13'], ['mes']],
            'texto' => [['mes' => 'noviembre'], ['mes']],
            'mes de un dígito' => [['mes' => '2026-1'], ['mes']],
            'fecha completa' => [['mes' => '2026-11-05'], ['mes']],
        ];
    }
}
