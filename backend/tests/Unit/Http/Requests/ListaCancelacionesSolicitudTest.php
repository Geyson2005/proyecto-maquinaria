<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Reservations\ListaCancelacionesSolicitud;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(ListaCancelacionesSolicitud::class)]
class ListaCancelacionesSolicitudTest extends TestCase
{
    use ValidaReglasSolicitudes;

    #[DataProvider('filtros')]
    public function test_ca114_valida_los_filtros_del_historial(array $datos, array $esperados): void
    {
        $this->assertEqualsCanonicalizing($esperados, $this->camposInvalidos(ListaCancelacionesSolicitud::class, $datos));
    }

    public static function filtros(): array
    {
        return [
            'sin filtros' => [[], []],
            'filtros válidos' => [['cliente_id' => 3, 'desde' => '2026-11-01', 'hasta' => '2026-11-30', 'busqueda' => 'desistió'], []],
            'cliente no numérico' => [['cliente_id' => 'abc'], ['cliente_id']],
            'fin antes del inicio' => [['desde' => '2026-11-10', 'hasta' => '2026-11-01'], ['hasta']],
            'fecha inválida' => [['hasta' => 'ayer'], ['hasta']],
        ];
    }
}
