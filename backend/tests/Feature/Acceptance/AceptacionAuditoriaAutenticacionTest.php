<?php

namespace Tests\Feature\Acceptance;

use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Services\Auth\ServicioAutenticacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AceptacionAuditoriaAutenticacionTest extends AceptacionTestCase
{
    use RefreshDatabase;

    private function requestWithSession(): Request
    {
        $solicitud = Request::create('/api/v1/autenticacion/iniciar-sesion', 'POST', [], [], [], ['REMOTE_ADDR' => '192.0.2.10']);
        $session = $this->app['session.store'];
        $session->start();
        $solicitud->setLaravelSession($session);
        $this->app->instance('request', $solicitud);

        return $solicitud;
    }

    public function test_ca029_registra_inicio_y_cierre_con_usuario_fecha_e_ip(): void
    {
        $this->travelTo(now()->startOfSecond());
        $usuario = Usuario::factory()->encargadoAlquileres()->create([
            'email' => 'auditoria@example.test', 'password' => Hash::make('ClaveSegura123'),
            'esta_activo' => true,
        ]);
        $solicitud = $this->requestWithSession();
        $servicio = $this->app->make(ServicioAutenticacion::class);

        $servicio->iniciarSesion($usuario->email, 'ClaveSegura123', $solicitud);
        $servicio->cerrarSesion($usuario, $solicitud);

        foreach (['autenticacion.sesion_iniciada', 'autenticacion.sesion_cerrada'] as $accion) {
            $registro = RegistroAuditoria::query()->where('accion', $accion)->where('entidad_id', $usuario->id)->sole();
            $this->assertSame($usuario->id, $registro->usuario_id);
            $this->assertSame('192.0.2.10', $registro->ip);
            $this->assertNotNull($registro->created_at);
            $this->assertTrue($registro->created_at->equalTo(now()));
        }
    }

    public function test_ca029_registra_acceso_fallido_con_correo_fecha_e_ip(): void
    {
        $this->travelTo(now()->startOfSecond());
        $solicitud = $this->requestWithSession();
        $exception = null;

        try {
            $this->app->make(ServicioAutenticacion::class)->iniciarSesion('ausente@example.test', 'ClaveSegura123', $solicitud);
        } catch (ValidationException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertGuest('web');
        $registro = RegistroAuditoria::query()->where('accion', 'autenticacion.inicio_fallido')->sole();
        $this->assertSame('ausente@example.test', $registro->valores_nuevos['email']);
        $this->assertSame('credenciales_invalidas', $registro->valores_nuevos['motivo']);
        $this->assertSame('192.0.2.10', $registro->ip);
        $this->assertNotNull($registro->created_at);
        $this->assertTrue($registro->created_at->equalTo(now()));
    }
}
