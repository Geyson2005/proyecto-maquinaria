<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Equipment\ListaEquipoHistorialSolicitud;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(ListaEquipoHistorialSolicitud::class)]
class ListaEquipoHistorialSolicitudTest extends TestCase
{
    use ValidaReglasSolicitudes;

    #[DataProvider('filtros')]
    public function test_ca090_valida_los_filtros_del_historial(array $datos, array $esperados): void
    {
        $this->assertEqualsCanonicalizing($esperados, $this->camposInvalidos(ListaEquipoHistorialSolicitud::class, $datos));
    }

    public static function filtros(): array
    {
        return [
            'sin filtros' => [[], []],
            'tipo válido' => [['tipo' => 'cambio_estado'], []],
            'rango válido' => [['desde' => '2026-11-01', 'hasta' => '2026-11-30'], []],
            'tipo desconocido' => [['tipo' => 'compra'], ['tipo']],
            'fin antes del inicio' => [['desde' => '2026-11-10', 'hasta' => '2026-11-01'], ['hasta']],
            'formato de fecha inválido' => [['desde' => '10-11-2026'], ['desde']],
        ];
    }
}
