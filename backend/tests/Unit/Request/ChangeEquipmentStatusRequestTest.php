<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Equipment\ChangeEquipmentStatusRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidatesRequestRules;
use Tests\TestCase;

/**
 * Clase bajo prueba: App\Http\Requests\Equipment\ChangeEquipmentStatusRequest
 *
 * Comprueba los estados que se pueden pedir desde la API (disponible, mantenimiento e
 * inactivo) y que el motivo sea obligatorio al pasar a mantenimiento o inactivo.
 */
#[CoversClass(ChangeEquipmentStatusRequest::class)]
class ChangeEquipmentStatusRequestTest extends TestCase
{
    use ValidatesRequestRules;

    
    #[DataProvider('cambios')]
    public function test_ca076_valida_el_destino_y_el_motivo_del_cambio_de_estado(array $datos, array $esperados): void
    {
        $this->assertSame($esperados, $this->camposInvalidos(ChangeEquipmentStatusRequest::class, $datos));
    }

    
    public static function cambios(): array
    {
        return [
            'mantenimiento con motivo' => [['status' => 'maintenance', 'reason' => 'Cambio de aceite'], []],
            'inactivo con motivo' => [['status' => 'inactive', 'reason' => 'Baja del inventario'], []],
            'disponible sin motivo' => [['status' => 'available'], []],
            'mantenimiento sin motivo' => [['status' => 'maintenance'], ['reason']],
            'inactivo sin motivo' => [['status' => 'inactive'], ['reason']],
            'inactivo con motivo vacío' => [['status' => 'inactive', 'reason' => ''], ['reason']],
            'destino alquilado' => [['status' => 'rented'], ['status']],
            'destino dañado' => [['status' => 'damaged'], ['status']],
            'sin estado' => [[], ['status']],
            'motivo demasiado largo' => [['status' => 'maintenance', 'reason' => str_repeat('m', 501)], ['reason']],
        ];
    }
}