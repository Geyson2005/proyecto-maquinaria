<?php

namespace Tests\Feature\Acceptance;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AceptacionSesionAutenticacionTest extends AceptacionTestCase
{
    use RefreshDatabase;

    private const LOGIN_URL = '/api/v1/autenticacion/iniciar-sesion';

    private const LOGOUT_URL = '/api/v1/autenticacion/cerrar-sesion';

    private const ME_URL = '/api/v1/autenticacion/yo';

    private function iniciarSesion(): Usuario
    {
        $usuario = Usuario::factory()->encargadoAlquileres()->create([
            'email' => 'sesion@example.test', 'password' => Hash::make('ClaveSegura123'),
            'esta_activo' => true,
        ]);
        $this->postJson(self::LOGIN_URL, [
            'email' => $usuario->email, 'password' => 'ClaveSegura123',
        ])->assertOk();
        $this->assertAuthenticatedAs($usuario, 'web');

        return $usuario;
    }

    public function test_ca007_cerrar_sesion_elimina_autenticacion_y_datos_de_sesion(): void
    {
        $this->iniciarSesion();
        $clave = Auth::guard('web')->getName();
        $session = $this->app['session.store'];
        $session->put('marca_prueba', 'debe_desaparecer');
        $anteriorId = $session->getId();

        $respuesta = $this->postJson(self::LOGOUT_URL);
        $respuesta->assertNoContent()->assertSessionMissing($clave)->assertSessionMissing('marca_prueba');
        $this->assertGuest('web');
        $this->assertNotSame($anteriorId, $session->getId());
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
        $usuario = $this->iniciarSesion();
        Auth::forgetGuards();

        $respuesta = $this->getJson(self::ME_URL)->assertOk();
        $datos = $respuesta->json('data') ?? $respuesta->json();
        $this->assertSame($usuario->id, $datos['id']);
        $this->assertSame($usuario->email, $datos['email']);
        $this->assertAuthenticatedAs($usuario, 'web');
    }
}
