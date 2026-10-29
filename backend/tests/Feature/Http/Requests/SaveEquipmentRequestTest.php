<?php

namespace Tests\Feature\Http\Requests;

use App\Http\Requests\Equipment\SaveEquipmentRequest;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractsWithEquipment;
use Tests\Support\ValidatesRequestRules;
use Tests\TestCase;

/**
 * Clase bajo prueba: App\Http\Requests\Equipment\SaveEquipmentRequest 
 *
 * Comprueba el formato del código, los campos obligatorios y sus largos, la tarifa,
 * que la categoría exista y esté activa, y que el código y la serie sean únicos
 * sin distinguir mayúsculas.
 */

#[CoversClass(SaveEquipmentRequest::class)]
class SaveEquipmentRequestTest extends TestCase
{
    use InteractsWithEquipment;
    use RefreshDatabase;
    use ValidatesRequestRules;

    
    #[DataProvider('payloads')]
    public function test_ca057_valida_los_datos_del_equipo(array $cambios, array $esperados): void
    {
        $datos = array_merge($this->datosEquipo(), $cambios);

        $this->assertSame($esperados, $this->camposInvalidos(SaveEquipmentRequest::class, $datos));
    }

    
    public static function payloads(): array
    {
        return [
            'datos válidos' => [[], []],
            'código demasiado corto' => [['code' => 'AB'], ['code']],
            'código con caracteres inválidos' => [['code' => 'EXC 001'], ['code']],
            'código demasiado largo' => [['code' => str_repeat('A', 31)], ['code']],
            'nombre demasiado corto' => [['name' => 'Ab'], ['name']],
            'categoría inexistente' => [['category_id' => 999999], ['category_id']],
            'marca vacía' => [['brand' => ''], ['brand']],
            'modelo demasiado largo' => [['model' => str_repeat('m', 101)], ['model']],
            'serie demasiado larga' => [['serial_number' => str_repeat('s', 101)], ['serial_number']],
            'descripción demasiado larga' => [['description' => str_repeat('d', 2001)], ['description']],
            'tarifa negativa' => [['daily_rate' => -1], ['daily_rate']],
            'tarifa no numérica' => [['daily_rate' => 'abc'], ['daily_rate']],
            'tarifa vacía' => [['daily_rate' => null], []],
        ];
    }

    public function test_ca057_los_datos_obligatorios_se_exigen(): void
    {
        $this->assertSame(
            ['brand', 'category_id', 'code', 'location', 'model', 'name'],
            $this->camposInvalidos(SaveEquipmentRequest::class, []),
        );
    }

    public function test_ca058_rechaza_un_codigo_que_ya_existe_sin_distinguir_mayusculas(): void
    {
        Equipment::factory()->create(['code' => 'EXC-001']);

        $datos = $this->datosEquipo(null, ['code' => 'exc-001', 'serial_number' => 'OTRA-1']);

        $this->assertSame(['code'], $this->camposInvalidos(SaveEquipmentRequest::class, $datos));
    }

    public function test_ca059_rechaza_una_serie_que_ya_existe_sin_distinguir_mayusculas(): void
    {
        Equipment::factory()->create(['serial_number' => 'CAT320-0001']);

        $datos = $this->datosEquipo(null, ['code' => 'EXC-002', 'serial_number' => 'cat320-0001']);

        $this->assertSame(['serial_number'], $this->camposInvalidos(SaveEquipmentRequest::class, $datos));
    }

    public function test_ca060_rechaza_una_categoria_desactivada(): void
    {
        $inactiva = EquipmentCategory::factory()->inactive()->create();

        $this->assertSame(['category_id'], $this->camposInvalidos(SaveEquipmentRequest::class, $this->datosEquipo($inactiva)));
    }
}