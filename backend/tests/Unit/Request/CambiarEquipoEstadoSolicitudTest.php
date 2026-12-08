<?php

namespace Tests\Unit\Request;

use App\Http\Requests\Equipment\CambiarEstadoEquipoSolicitud;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(CambiarEstadoEquipoSolicitud::class)]
class CambiarEquipoEstadoSolicitudTest extends TestCase
{
    use ValidaReglasSolicitudes;

    #[DataProvider('cambios')]
    public function test_ca076_valida_el_destino_y_el_motivo_del_cambio_de_estado(array $datos, array $esperados): void
    {
        $this->assertEqualsCanonicalizing($esperados, $this->camposInvalidos(CambiarEstadoEquipoSolicitud::class, $datos));
    }

    public static function cambios(): array
    {
        return [
            'mantenimiento con motivo' => [['estado' => 'mantenimiento', 'motivo' => 'Cambio de aceite'], []],
            'inactivo con motivo' => [['estado' => 'inactivo', 'motivo' => 'Baja del inventario'], []],
            'disponible sin motivo' => [['estado' => 'disponible'], []],
            'mantenimiento sin motivo' => [['estado' => 'mantenimiento'], ['motivo']],
            'inactivo sin motivo' => [['estado' => 'inactivo'], ['motivo']],
            'inactivo con motivo vacío' => [['estado' => 'inactivo', 'motivo' => ''], ['motivo']],
            'destino alquilado' => [['estado' => 'alquilado'], ['estado']],
            'destino dañado' => [['estado' => 'danado'], ['estado']],
            'sin estado' => [[], ['estado']],
            'motivo demasiado largo' => [['estado' => 'mantenimiento', 'motivo' => str_repeat('m', 501)], ['motivo']],
        ];
    }
}
