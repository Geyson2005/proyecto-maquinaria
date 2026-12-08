<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Reservations\CancelarReservaSolicitud;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(CancelarReservaSolicitud::class)]
class CancelarReservaSolicitudTest extends TestCase
{
    use ValidaReglasSolicitudes;

    #[DataProvider('casos')]
    public function test_ca110_valida_el_motivo_obligatorio_de_la_cancelacion(array $datos, array $esperados): void
    {
        $this->assertEqualsCanonicalizing($esperados, $this->camposInvalidos(CancelarReservaSolicitud::class, $datos));
    }

    public static function casos(): array
    {
        return [
            'con motivo' => [['motivo' => 'El cliente desistió'], []],
            'sin motivo' => [[], ['motivo']],
            'motivo vacío' => [['motivo' => ''], ['motivo']],
            'motivo demasiado largo' => [['motivo' => str_repeat('m', 501)], ['motivo']],
        ];
    }
}
