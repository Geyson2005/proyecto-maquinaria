<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(LoginRequest::class)]

class LoginRequestTest extends TestCase
{
    #[DataProvider('payloadsProvider')]
    public function test_ca003_valida_los_datos_de_inicio_de_sesion(array $data, array $expectedFields): void
    {
        $request = LoginRequest::create('/api/v1/auth/login', 'POST', $data);
        $validator = Validator::make($data, $request->rules());
        $validator->fails();

        $fields = array_keys($validator->errors()->toArray());
        sort($fields);

        $this->assertSame($expectedFields, $fields);
    }

    public static function payloadsProvider(): array
    {
        return [
            'datos válidos' => [['email' => 'ana@example.com', 'password' => 'x'], []],
            'sin datos' => [[], ['email', 'password']],
            'correo inválido' => [['email' => 'no-es-correo', 'password' => 'x'], ['email']],
            'contraseña vacía' => [['email' => 'ana@example.com', 'password' => ''], ['password']],
            'correo demasiado largo' => [['email' => str_repeat('a', 250).'@example.test', 'password' => 'x'], ['email']],
        ];

    }
}
