<?php

namespace Tests\Feature\Acceptance;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthSessionAcceptanceTest extends AcceptanceTestCase
{
    use RefreshDatabase;

    private const LOGIN_URL = '/api/v1/auth/login';
    private const LOGOUT_URL = '/api/v1/auth/logout';
    private const ME_URL = '/api/v1/auth/me';

    private function iniciarSesion(): User
    {
        $user = User::factory()->rentalManager()->create([
            'email' => 'sesion@example.test', 'password' => Hash::make('ClaveSegura123'),
            'is_active' => true,
        ]);
        $this->postJson(self::LOGIN_URL, [
            'email' => $user->email, 'password' => 'ClaveSegura123',
        ])->assertOk();
        $this->assertAuthenticatedAs($user, 'web');

        return $user;
    }

    public function test_ca007_cerrar_sesion_elimina_autenticacion_y_datos_de_sesion(): void
    {
        $this->iniciarSesion();
        $key = Auth::guard('web')->getName();
        $session = $this->app['session.store'];
        $session->put('marca_prueba', 'debe_desaparecer');
        $oldId = $session->getId();

        $response = $this->postJson(self::LOGOUT_URL);
        $response->assertNoContent()->assertSessionMissing($key)->assertSessionMissing('marca_prueba');
        $this->assertGuest('web');
        $this->assertNotSame($oldId, $session->getId());
    }

    public function test_ca008_peticion_privada_despues_del_cierre_recibe_401(): void
    {
        $this->iniciarSesion();
        $this->postJson(self::LOGOUT_URL)->assertNoContent();

        
        Auth::forgetGuards();
        $this->getJson(self::ME_URL)->assertUnauthorized()->assertJsonMissingPath('data');
        $this->assertGuest('web');
    }

    public function test_ca011_recupera_el_usuario_desde_la_sesion_vigente(): void
    {
        $user = $this->iniciarSesion();
        Auth::forgetGuards();

        $response = $this->getJson(self::ME_URL)->assertOk();
        $data = $response->json('data') ?? $response->json();
        $this->assertSame($user->id, $data['id']);
        $this->assertSame($user->email, $data['email']);
        $this->assertAuthenticatedAs($user, 'web');
    }
}
