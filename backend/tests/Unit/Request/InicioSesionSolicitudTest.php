<?php

namespace Tests\Unit\Request;

use App\Http\Requests\Auth\InicioSesionSolicitud;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(InicioSesionSolicitud::class)]

class InicioSesionSolicitudTest extends TestCase
{
    #[DataProvider('payloadsProvider')]
    public function test_ca003_valida_los_datos_de_inicio_de_sesion(array $datos, array $previstaFields): void
    {
        $solicitud = InicioSesionSolicitud::create('/api/v1/autenticacion/iniciar-sesion', 'POST', $datos);
        $validador = Validator::make($datos, $solicitud->rules());
        $validador->fails();

        $fields = array_keys($validador->errors()->toArray());
        sort($fields);

        $this->assertSame($previstaFields, $fields);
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
