<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\RentalRequests\CancelarSolicitudAlquilerSolicitud;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(CancelarSolicitudAlquilerSolicitud::class)]
class CancelarAlquilerSolicitudSolicitudTest extends TestCase
{
    use ValidaReglasSolicitudes;

    #[DataProvider('casos')]
    public function test_ca097_valida_el_motivo_opcional_de_la_cancelacion(array $datos, array $esperados): void
    {
        $this->assertEqualsCanonicalizing($esperados, $this->camposInvalidos(CancelarSolicitudAlquilerSolicitud::class, $datos));
    }

    public static function casos(): array
    {
        return [
            'sin motivo' => [[], []],
            'con motivo' => [['motivo' => 'El cliente ya no lo necesita'], []],
            'motivo demasiado largo' => [['motivo' => str_repeat('m', 501)], ['motivo']],
        ];
    }
}
