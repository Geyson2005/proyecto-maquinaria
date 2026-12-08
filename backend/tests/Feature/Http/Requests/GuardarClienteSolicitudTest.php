<?php

namespace Tests\Feature\Http\Requests;

use App\Http\Requests\Customers\GuardarClienteSolicitud;
use App\Models\Cliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(GuardarClienteSolicitud::class)]
class GuardarClienteSolicitudTest extends TestCase
{
    use RefreshDatabase;

    private const VALID = [
        'tipo_documento' => 'dni',
        'numero_documento' => '12345678',
        'nombre' => 'Cliente Prueba',
        'telefono' => '999111222',
    ];

    private function failedFields(array $datos): array
    {
        $solicitud = GuardarClienteSolicitud::create('/api/v1/clientes', 'POST', $datos);
        $validador = Validator::make($datos, $solicitud->rules(), $solicitud->messages());
        $validador->fails();

        $fields = array_keys($validador->errors()->toArray());
        sort($fields);

        return $fields;
    }

    #[DataProvider('payloadsProvider')]
    public function test_ca039_valida_los_datos_del_cliente(array $datos, array $previstaFields): void
    {
        $this->assertEqualsCanonicalizing($previstaFields, $this->failedFields($datos));
    }

    public static function payloadsProvider(): array
    {
        $with = fn (array $cambios) => array_merge(self::VALID, $cambios);

        return [
            'dni válido' => [self::VALID, []],
            'ruc válido' => [$with(['tipo_documento' => 'ruc', 'numero_documento' => '20123456789']), []],
            'carné de extranjería de 9 caracteres' => [$with(['tipo_documento' => 'ce', 'numero_documento' => 'AB1234567']), []],
            'carné de extranjería de 12 caracteres' => [$with(['tipo_documento' => 'ce', 'numero_documento' => 'AB1234567890']), []],
            'pasaporte de 6 caracteres' => [$with(['tipo_documento' => 'pasaporte', 'numero_documento' => 'A12345']), []],
            'dni de 7 dígitos' => [$with(['numero_documento' => '1234567']), ['numero_documento']],
            'dni con letras' => [$with(['numero_documento' => '1234567a']), ['numero_documento']],
            'ruc de 10 dígitos' => [$with(['tipo_documento' => 'ruc', 'numero_documento' => '2012345678']), ['numero_documento']],
            'carné de extranjería de 8 caracteres' => [$with(['tipo_documento' => 'ce', 'numero_documento' => 'AB123456']), ['numero_documento']],
            'carné de extranjería de 13 caracteres' => [$with(['tipo_documento' => 'ce', 'numero_documento' => 'AB12345678901']), ['numero_documento']],
            'pasaporte de 5 caracteres' => [$with(['tipo_documento' => 'pasaporte', 'numero_documento' => 'A1234']), ['numero_documento']],
            'pasaporte de 13 caracteres' => [$with(['tipo_documento' => 'pasaporte', 'numero_documento' => 'A123456789012']), ['numero_documento']],
            'tipo de documento desconocido' => [$with(['tipo_documento' => 'licencia']), ['tipo_documento']],
            'sin datos' => [[], ['numero_documento', 'tipo_documento', 'nombre', 'telefono']],
            'correo inválido' => [$with(['email' => 'no-es-correo']), ['email']],
            'nombre demasiado corto' => [$with(['nombre' => 'Ab']), ['nombre']],
        ];
    }

    public function test_ca038_rechaza_documento_con_tipo_y_numero_duplicados(): void
    {
        Cliente::factory()->create(['tipo_documento' => 'dni', 'numero_documento' => '12345678']);

        $this->assertEqualsCanonicalizing(['numero_documento'], $this->failedFields(self::VALID));
    }
}
