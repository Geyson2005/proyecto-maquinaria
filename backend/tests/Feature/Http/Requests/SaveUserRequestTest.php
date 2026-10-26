<?php

namespace Tests\Feature\Http\Requests;


use App\Http\Requests\Users\SaveUserRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;


#[CoversClass(SaveUserRequest::class)]
class SaveUserRequestTest extends TestCase
{
    use RefreshDatabase;

    private const VALID = [
        'name' => 'Usuario Prueba',
        'email' => 'prueba@example.test',
        'role' => 'rental_manager',
        'password' => 'Clave12345',
    ];

    
    private function failedFields(array $data): array
    {
        $request = SaveUserRequest::create('/api/v1/users', 'POST', $data);
        $validator = Validator::make($data, $request->rules(), $request->messages());
        $validator->fails();

        $fields = array_keys($validator->errors()->toArray());
        sort($fields);

        return $fields;
    }

    
    #[DataProvider('payloadsProvider')]
    public function test_ca012_ca017_valida_los_datos_del_usuario(array $data, array $expectedFields): void
    {
        $this->assertSame($expectedFields, $this->failedFields($data));
    }

    
    public static function payloadsProvider(): array
    {
        return [
            'datos válidos' => [self::VALID, []],
            'sin datos' => [[], ['email', 'name', 'password', 'role']],
            'nombre demasiado corto' => [array_merge(self::VALID, ['name' => 'Ab']), ['name']],
            'nombre demasiado largo' => [array_merge(self::VALID, ['name' => str_repeat('u', 101)]), ['name']],
            'correo inválido' => [array_merge(self::VALID, ['email' => 'no-es-correo']), ['email']],
            'rol del asistente' => [array_merge(self::VALID, ['role' => 'assistant']), ['role']],
            'rol desconocido' => [array_merge(self::VALID, ['role' => 'superusuario']), ['role']],
            'contraseña corta' => [array_merge(self::VALID, ['password' => 'corta1']), ['password']],
            'contraseña sin números' => [array_merge(self::VALID, ['password' => 'sinnumeroslargos']), ['password']],
            'contraseña sin letras' => [array_merge(self::VALID, ['password' => '12345678']), ['password']],
        ];
    }

    public function test_ca016_rechaza_correo_perteneciente_a_otro_usuario(): void
    {
        User::factory()->create(['email' => 'prueba@example.test']);

        $this->assertSame(['email'], $this->failedFields(self::VALID));
    }
}