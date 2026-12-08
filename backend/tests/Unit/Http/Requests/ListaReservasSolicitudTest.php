<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Reservations\ListaReservasSolicitud;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(ListaReservasSolicitud::class)]
class ListaReservasSolicitudTest extends TestCase
{
    use ValidaReglasSolicitudes;

    #[DataProvider('filtros')]
    public function test_ca105_valida_los_filtros_del_listado(array $datos, array $esperados): void
    {
        $this->assertEqualsCanonicalizing($esperados, $this->camposInvalidos(ListaReservasSolicitud::class, $datos));
    }

    public static function filtros(): array
    {
        return [
            'sin filtros' => [[], []],
            'filtros válidos' => [['estado' => 'cancelado', 'cliente_id' => 3, 'solicitud_alquiler_id' => 5, 'desde' => '2026-12-01', 'hasta' => '2026-12-31'], []],
            'estado desconocido' => [['estado' => 'pendiente'], ['estado']],
            'solicitud no numérica' => [['solicitud_alquiler_id' => 'abc'], ['solicitud_alquiler_id']],
            'fin antes del inicio' => [['desde' => '2026-12-10', 'hasta' => '2026-12-01'], ['hasta']],
            'más de 100 por página' => [['per_page' => 101], ['per_page']],
        ];
    }
}
