<?php

namespace Tests\Feature\Http\Requests;

use App\Http\Requests\Users\GuardarUsuarioSolicitud;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(GuardarUsuarioSolicitud::class)]
class GuardarUsuarioSolicitudTest extends TestCase
{
    use RefreshDatabase;

    private const VALID = [
        'nombre' => 'Usuario Prueba',
        'email' => 'prueba@example.test',
        'rol' => 'encargado_alquileres',
        'password' => 'Clave12345',
    ];

    private function failedFields(array $datos): array
    {
        $solicitud = GuardarUsuarioSolicitud::create('/api/v1/usuarios', 'POST', $datos);
        $validador = Validator::make($datos, $solicitud->rules(), $solicitud->messages());
        $validador->fails();

        $fields = array_keys($validador->errors()->toArray());
        sort($fields);

        return $fields;
    }

    #[DataProvider('payloadsProvider')]
    public function test_ca012_ca017_valida_los_datos_del_usuario(array $datos, array $previstaFields): void
    {
        $this->assertEqualsCanonicalizing($previstaFields, $this->failedFields($datos));
    }

    public static function payloadsProvider(): array
    {
        return [
            'datos válidos' => [self::VALID, []],
            'sin datos' => [[], ['email', 'nombre', 'password', 'rol']],
            'nombre demasiado corto' => [array_merge(self::VALID, ['nombre' => 'Ab']), ['nombre']],
            'nombre demasiado largo' => [array_merge(self::VALID, ['nombre' => str_repeat('u', 101)]), ['nombre']],
            'correo inválido' => [array_merge(self::VALID, ['email' => 'no-es-correo']), ['email']],
            'rol del asistente' => [array_merge(self::VALID, ['rol' => 'asistente']), ['rol']],
            'rol desconocido' => [array_merge(self::VALID, ['rol' => 'superusuario']), ['rol']],
            'contraseña corta' => [array_merge(self::VALID, ['password' => 'corta1']), ['password']],
            'contraseña sin números' => [array_merge(self::VALID, ['password' => 'sinnumeroslargos']), ['password']],
            'contraseña sin letras' => [array_merge(self::VALID, ['password' => '12345678']), ['password']],
        ];
    }

    public function test_ca016_rechaza_correo_perteneciente_a_otro_usuario(): void
    {
        Usuario::factory()->create(['email' => 'prueba@example.test']);

        $this->assertEqualsCanonicalizing(['email'], $this->failedFields(self::VALID));
    }
}
