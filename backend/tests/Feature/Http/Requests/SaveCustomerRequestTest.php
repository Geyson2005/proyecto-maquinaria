<?php

namespace Tests\Feature\Http\Requests;

use App\Http\Requests\Customers\SaveCustomerRequest;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;



#[CoversClass(SaveCustomerRequest::class)]
class SaveCustomerRequestTest extends TestCase
{
    use RefreshDatabase;

    private const VALID = [
        'document_type' => 'dni',
        'document_number' => '12345678',
        'name' => 'Cliente Prueba',
        'phone' => '999111222',
    ];


    private function failedFields(array $data): array
    {
        $request = SaveCustomerRequest::create('/api/v1/customers', 'POST', $data);
        $validator = Validator::make($data, $request->rules(), $request->messages());
        $validator->fails();

        $fields = array_keys($validator->errors()->toArray());
        sort($fields);

        return $fields;
    }


    #[DataProvider('payloadsProvider')]
    public function test_ca039_valida_los_datos_del_cliente(array $data, array $expectedFields): void
    {
        $this->assertSame($expectedFields, $this->failedFields($data));
    }
    
    public static function payloadsProvider(): array
    {
        $with = fn (array $override) => array_merge(self::VALID, $override);

        return [
            'dni válido' => [self::VALID, []],
            'ruc válido' => [$with(['document_type' => 'ruc', 'document_number' => '20123456789']), []],
            'carné de extranjería de 9 caracteres' => [$with(['document_type' => 'ce', 'document_number' => 'AB1234567']), []],
            'carné de extranjería de 12 caracteres' => [$with(['document_type' => 'ce', 'document_number' => 'AB1234567890']), []],
            'pasaporte de 6 caracteres' => [$with(['document_type' => 'passport', 'document_number' => 'A12345']), []],
            'dni de 7 dígitos' => [$with(['document_number' => '1234567']), ['document_number']],
            'dni con letras' => [$with(['document_number' => '1234567a']), ['document_number']],
            'ruc de 10 dígitos' => [$with(['document_type' => 'ruc', 'document_number' => '2012345678']), ['document_number']],
            'carné de extranjería de 8 caracteres' => [$with(['document_type' => 'ce', 'document_number' => 'AB123456']), ['document_number']],
            'carné de extranjería de 13 caracteres' => [$with(['document_type' => 'ce', 'document_number' => 'AB12345678901']), ['document_number']],
            'pasaporte de 5 caracteres' => [$with(['document_type' => 'passport', 'document_number' => 'A1234']), ['document_number']],
            'pasaporte de 13 caracteres' => [$with(['document_type' => 'passport', 'document_number' => 'A123456789012']), ['document_number']],
            'tipo de documento desconocido' => [$with(['document_type' => 'licencia']), ['document_type']],
            'sin datos' => [[], ['document_number', 'document_type', 'name', 'phone']],
            'correo inválido' => [$with(['email' => 'no-es-correo']), ['email']],
            'nombre demasiado corto' => [$with(['name' => 'Ab']), ['name']],
        ];
    }

    public function test_ca038_rechaza_documento_con_tipo_y_numero_duplicados(): void
    {
        Customer::factory()->create(['document_type' => 'dni', 'document_number' => '12345678']);

        $this->assertSame(['document_number'], $this->failedFields(self::VALID));
    }

    
}