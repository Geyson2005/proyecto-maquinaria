<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Usuario;
use App\Services\Auth\ServicioAutenticacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AutenticacionControllerInicioSesionTest extends TestCase
{
    use RefreshDatabase;

    private const LOGIN_URL = '/api/v1/autenticacion/iniciar-sesion';

    private const FRONTEND_ORIGIN = 'http://127.0.0.1:5173';

    private const VALID_PASSWORD = 'ClaveSegura123';

    private const MAX_FAILED_ATTEMPTS = 5;

    private const INVALID_CREDENTIALS_STATUS = 422;

    private const INVALID_CREDENTIALS_MESSAGE = 'Credenciales incorrectas.';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'sanctum.stateful' => ['127.0.0.1:5173'],
            'cache.default' => 'array',
        ]);

        $this->withHeaders([
            'Accept' => 'application/json',
            'Origin' => self::FRONTEND_ORIGIN,
            'Referer' => self::FRONTEND_ORIGIN.'/',
        ]);
    }

    private function createUser(bool $activo = true): Usuario
    {
        return Usuario::factory()->create([
            'nombre' => 'Usuario Prueba',
            'email' => 'usuario@example.test',
            'password' => Hash::make(self::VALID_PASSWORD),
            'rol' => 'encargado_alquileres',
            'esta_activo' => $activo,
        ]);
    }

    public function test_ca001_usuario_activo_puede_iniciar_sesion(): void
    {
        $usuario = $this->createUser();

        $this->assertGuest('web');

        $respuesta = $this->postJson(self::LOGIN_URL, [
            'email' => $usuario->email,
            'password' => self::VALID_PASSWORD,
        ]);

        $respuesta
            ->assertOk()
            ->assertJsonPath('data.id', $usuario->id)
            ->assertJsonPath('data.email', $usuario->email)
            ->assertJsonPath('data.rol', 'encargado_alquileres');

        $this->assertAuthenticatedAs($usuario, 'web');

        $respuesta->assertSessionHas(
            Auth::guard('web')->getName(),
            $usuario->getAuthIdentifier(),
        );
    }

    #[DataProvider('invalidCredentialsProvider')]
    public function test_ca002_rechaza_credenciales_incorrectas(
        string $correo,
        string $contrasena,
    ): void {
        $this->createUser();

        $respuesta = $this->postJson(self::LOGIN_URL, [
            'email' => $correo,
            'password' => $contrasena,
        ]);

        $respuesta
            ->assertStatus(self::INVALID_CREDENTIALS_STATUS)
            ->assertJsonPath(
                'message',
                self::INVALID_CREDENTIALS_MESSAGE,
            )
            ->assertJsonMissingPath('data');

        $this->assertGuest('web');

        $respuesta->assertSessionMissing(
            Auth::guard('web')->getName(),
        );
    }

    public static function invalidCredentialsProvider(): array
    {
        return [
            'contraseña incorrecta' => [
                'usuario@example.test',
                'Incorrecta456',
            ],
            'correo no registrado' => [
                'noexiste@example.test',
                self::VALID_PASSWORD,
            ],
        ];
    }

    #[DataProvider('invalidLoginDataProvider')]
    public function test_ca003_invalid_data_is_rejected_before_authentication(
        array $datos,
        array $previstaErrores,
    ): void {
        $this->mock(
            ServicioAutenticacion::class,
            function (MockInterface $mock): void {
                $mock->shouldNotReceive('login');
            },
        );

        $respuesta = $this->postJson(
            self::LOGIN_URL,
            $datos,
        );

        $respuesta
            ->assertUnprocessable()
            ->assertJsonValidationErrors($previstaErrores);

        $this->assertGuest('web');

        $respuesta->assertSessionMissing(
            Auth::guard('web')->getName(),
        );
    }

    public static function invalidLoginDataProvider(): array
    {
        return [
            'sin campos obligatorios' => [
                [],
                ['email', 'password'],
            ],
            'correo vacío' => [
                [
                    'email' => '',
                    'password' => self::VALID_PASSWORD,
                ],
                ['email'],
            ],
            'correo con formato inválido' => [
                [
                    'email' => 'correo-invalido',
                    'password' => self::VALID_PASSWORD,
                ],
                ['email'],
            ],
            'contraseña vacía' => [
                [
                    'email' => 'usuario@example.test',
                    'password' => '',
                ],
                ['password'],
            ],
        ];
    }

    public function test_ca004_login_is_blocked_after_too_many_failed_attempts(): void
    {
        $this->freezeTime();

        $usuario = $this->createUser();

        $datos = [
            'email' => $usuario->email,
            'password' => 'Incorrecta456',
        ];

        for ($attempt = 0; $attempt < self::MAX_FAILED_ATTEMPTS; $attempt++) {
            $this->postJson(self::LOGIN_URL, $datos)
                ->assertStatus(self::INVALID_CREDENTIALS_STATUS);
        }

        $respuesta = $this->postJson(
            self::LOGIN_URL,
            $datos,
        );

        $respuesta
            ->assertStatus(429)
            ->assertJsonPath('codigo', 'DEMASIADOS_INTENTOS')
            ->assertHeader('Retry-After');

        $retryAfter = $respuesta->headers->get('Retry-After');

        $this->assertNotNull($retryAfter);
        $this->assertMatchesRegularExpression('/^[0-9]+$/', $retryAfter);

        $segundos = (int) $retryAfter;

        $this->assertGreaterThan(0, $segundos);
        $this->assertLessThanOrEqual(60, $segundos);

        $this->assertGuest('web');

        $respuesta->assertSessionMissing(
            Auth::guard('web')->getName(),
        );
    }

    public function test_ca005_usuario_inactivo_no_puede_iniciar_sesion(): void
    {
        $usuario = $this->createUser(activo: false);

        $respuesta = $this->postJson(self::LOGIN_URL, [
            'email' => $usuario->email,
            'password' => self::VALID_PASSWORD,
        ]);

        $respuesta
            ->assertForbidden()
            ->assertJsonPath('codigo', 'CUENTA_DESACTIVADA')
            ->assertJsonPath(
                'message',
                'Cuenta desactivada. Contacte al administrador.',
            )
            ->assertJsonMissingPath('data');

        $this->assertGuest('web');

        $respuesta->assertSessionMissing(
            Auth::guard('web')->getName(),
        );
    }
}
