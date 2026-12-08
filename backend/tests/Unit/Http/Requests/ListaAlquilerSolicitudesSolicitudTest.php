<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\RentalRequests\ListarSolicitudesAlquilerSolicitud;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(ListarSolicitudesAlquilerSolicitud::class)]
class ListaAlquilerSolicitudesSolicitudTest extends TestCase
{
    use ValidaReglasSolicitudes;

    #[DataProvider('filtros')]
    public function test_ca099_valida_los_filtros_del_listado(array $datos, array $esperados): void
    {
        $this->assertEqualsCanonicalizing($esperados, $this->camposInvalidos(ListarSolicitudesAlquilerSolicitud::class, $datos));
    }

    public static function filtros(): array
    {
        return [
            'sin filtros' => [[], []],
            'filtros válidos' => [['estado' => 'aprobada', 'origen' => 'asistente', 'cliente_id' => 3, 'desde' => '2026-12-01', 'hasta' => '2026-12-31'], []],
            'estado desconocido' => [['estado' => 'desconocido'], ['estado']],
            'origen desconocido' => [['origen' => 'web'], ['origen']],
            'cliente no numérico' => [['cliente_id' => 'abc'], ['cliente_id']],
            'fin antes del inicio' => [['desde' => '2026-12-10', 'hasta' => '2026-12-01'], ['hasta']],
            'fecha inválida' => [['desde' => '10/12/2026'], ['desde']],
        ];
    }
}
