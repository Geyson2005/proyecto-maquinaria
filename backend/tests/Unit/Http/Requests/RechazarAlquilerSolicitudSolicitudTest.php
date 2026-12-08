<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\RentalRequests\RechazarSolicitudAlquilerSolicitud;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(RechazarSolicitudAlquilerSolicitud::class)]
class RechazarAlquilerSolicitudSolicitudTest extends TestCase
{
    use ValidaReglasSolicitudes;

    #[DataProvider('casos')]
    public function test_ca096_valida_el_motivo_del_rechazo(array $datos, array $esperados): void
    {
        $this->assertEqualsCanonicalizing($esperados, $this->camposInvalidos(RechazarSolicitudAlquilerSolicitud::class, $datos));
    }

    public static function casos(): array
    {
        return [
            'con motivo' => [['motivo' => 'Sin disponibilidad en el periodo'], []],
            'sin motivo' => [[], ['motivo']],
            'motivo vacío' => [['motivo' => ''], ['motivo']],
            'motivo en el límite de 500' => [['motivo' => str_repeat('m', 500)], []],
            'motivo demasiado largo' => [['motivo' => str_repeat('m', 501)], ['motivo']],
        ];
    }
}
