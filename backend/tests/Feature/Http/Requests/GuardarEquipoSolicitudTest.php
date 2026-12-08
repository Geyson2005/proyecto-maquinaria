<?php

namespace Tests\Feature\Http\Requests;

use App\Http\Requests\Equipment\GuardarEquipoSolicitud;
use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractuaConEquipos;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(GuardarEquipoSolicitud::class)]
class GuardarEquipoSolicitudTest extends TestCase
{
    use InteractuaConEquipos;
    use RefreshDatabase;
    use ValidaReglasSolicitudes;

    #[DataProvider('payloads')]
    public function test_ca057_valida_los_datos_del_equipo(array $cambios, array $esperados): void
    {
        $datos = array_merge($this->datosEquipo(), $cambios);

        $this->assertEqualsCanonicalizing($esperados, $this->camposInvalidos(GuardarEquipoSolicitud::class, $datos));
    }

    public static function payloads(): array
    {
        return [
            'datos válidos' => [[], []],
            'código demasiado corto' => [['codigo' => 'AB'], ['codigo']],
            'código con caracteres inválidos' => [['codigo' => 'EXC 001'], ['codigo']],
            'código demasiado largo' => [['codigo' => str_repeat('A', 31)], ['codigo']],
            'nombre demasiado corto' => [['nombre' => 'Ab'], ['nombre']],
            'categoría inexistente' => [['categoria_id' => 999999], ['categoria_id']],
            'marca vacía' => [['marca' => ''], ['marca']],
            'modelo demasiado largo' => [['modelo' => str_repeat('m', 101)], ['modelo']],
            'serie demasiado larga' => [['numero_serie' => str_repeat('s', 101)], ['numero_serie']],
            'descripción demasiado larga' => [['descripcion' => str_repeat('d', 2001)], ['descripcion']],
            'tarifa negativa' => [['tarifa_diaria' => -1], ['tarifa_diaria']],
            'tarifa no numérica' => [['tarifa_diaria' => 'abc'], ['tarifa_diaria']],
            'tarifa vacía' => [['tarifa_diaria' => null], []],
        ];
    }

    public function test_ca057_los_datos_obligatorios_se_exigen(): void
    {
        $this->assertEqualsCanonicalizing(
            ['marca', 'categoria_id', 'codigo', 'ubicacion', 'modelo', 'nombre'],
            $this->camposInvalidos(GuardarEquipoSolicitud::class, []),
        );
    }

    public function test_ca058_rechaza_un_codigo_que_ya_existe_sin_distinguir_mayusculas(): void
    {
        Equipo::factory()->create(['codigo' => 'EXC-001']);

        $datos = $this->datosEquipo(null, ['codigo' => 'exc-001', 'numero_serie' => 'OTRA-1']);

        $this->assertEqualsCanonicalizing(['codigo'], $this->camposInvalidos(GuardarEquipoSolicitud::class, $datos));
    }

    public function test_ca059_rechaza_una_serie_que_ya_existe_sin_distinguir_mayusculas(): void
    {
        Equipo::factory()->create(['numero_serie' => 'CAT320-0001']);

        $datos = $this->datosEquipo(null, ['codigo' => 'EXC-002', 'numero_serie' => 'cat320-0001']);

        $this->assertEqualsCanonicalizing(['numero_serie'], $this->camposInvalidos(GuardarEquipoSolicitud::class, $datos));
    }

    public function test_ca060_rechaza_una_categoria_desactivada(): void
    {
        $inactiva = CategoriaEquipo::factory()->inactivo()->create();

        $this->assertEqualsCanonicalizing(['categoria_id'], $this->camposInvalidos(GuardarEquipoSolicitud::class, $this->datosEquipo($inactiva)));
    }
}
