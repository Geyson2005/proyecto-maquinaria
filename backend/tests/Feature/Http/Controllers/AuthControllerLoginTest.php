<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use App\Services\Auth\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthControllerLoginTest extends TestCase
{
    use RefreshDatabase;

    private const LOGIN_URL = '/api/v1/auth/login';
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

    private function createUser(bool $active = true): User
    {
        return User::factory()->create([
            'name' => 'Usuario Prueba',
            'email' => 'usuario@example.test',
            'password' => Hash::make(self::VALID_PASSWORD),
            'role' => 'rental_manager',
            'is_active' => $active,
        ]);
    }

    
    public function test_ca001_usuario_activo_puede_iniciar_sesion(): void
    {
        $user = $this->createUser();

        $this->assertGuest('web');

        $response = $this->postJson(self::LOGIN_URL, [
            'email' => $user->email,
            'password' => self::VALID_PASSWORD,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.role', 'rental_manager');

        $this->assertAuthenticatedAs($user, 'web');

        $response->assertSessionHas(
            Auth::guard('web')->getName(),
            $user->getAuthIdentifier(),
        );
    }

    
    #[DataProvider('invalidCredentialsProvider')]
    public function test_ca002_rechaza_credenciales_incorrectas(
        string $email,
        string $password,
    ): void {
        $this->createUser();

        $response = $this->postJson(self::LOGIN_URL, [
            'email' => $email,
            'password' => $password,
        ]);

        $response
            ->assertStatus(self::INVALID_CREDENTIALS_STATUS)
            ->assertJsonPath(
                'message',
                self::INVALID_CREDENTIALS_MESSAGE,
            )
            ->assertJsonMissingPath('data');

        $this->assertGuest('web');

        $response->assertSessionMissing(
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
        array $payload,
        array $expectedErrors,
    ): void {
        $this->mock(
            AuthService::class,
            function (MockInterface $mock): void {
                $mock->shouldNotReceive('login');
            },
        );

        $response = $this->postJson(
            self::LOGIN_URL,
            $payload,
        );

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors($expectedErrors);

        $this->assertGuest('web');

        $response->assertSessionMissing(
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

        $user = $this->createUser();

        $payload = [
            'email' => $user->email,
            'password' => 'Incorrecta456',
        ];

        for ($attempt = 0; $attempt < self::MAX_FAILED_ATTEMPTS; $attempt++) {
            $this->postJson(self::LOGIN_URL, $payload)
                ->assertStatus(self::INVALID_CREDENTIALS_STATUS);
        }

        $response = $this->postJson(
            self::LOGIN_URL,
            $payload,
        );

        $response
            ->assertStatus(429)
            ->assertJsonPath('code', 'TOO_MANY_ATTEMPTS')
            ->assertHeader('Retry-After');

        $retryAfter = $response->headers->get('Retry-After');

        $this->assertNotNull($retryAfter);
        $this->assertMatchesRegularExpression('/^[0-9]+$/', $retryAfter);

        $seconds = (int) $retryAfter;

        $this->assertGreaterThan(0, $seconds);
        $this->assertLessThanOrEqual(60, $seconds);

        $this->assertGuest('web');

        $response->assertSessionMissing(
            Auth::guard('web')->getName(),
        );
    }

    
    public function test_ca005_usuario_inactivo_no_puede_iniciar_sesion(): void
    {
        $user = $this->createUser(active: false);

        $response = $this->postJson(self::LOGIN_URL, [
            'email' => $user->email,
            'password' => self::VALID_PASSWORD,
        ]);

        $response
            ->assertForbidden()
            ->assertJsonPath('code', 'ACCOUNT_DISABLED')
            ->assertJsonPath(
                'message',
                'Cuenta desactivada. Contacte al administrador.',
            )
            ->assertJsonMissingPath('data');

        $this->assertGuest('web');

        $response->assertSessionMissing(
            Auth::guard('web')->getName(),
        );
    }
}