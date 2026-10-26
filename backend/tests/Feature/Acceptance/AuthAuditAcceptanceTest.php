<?php

namespace Tests\Feature\Acceptance;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Auth\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthAuditAcceptanceTest extends AcceptanceTestCase
{
    use RefreshDatabase;

    private function requestWithSession(): Request
    {
        $request = Request::create('/api/v1/auth/login', 'POST', [], [], [], ['REMOTE_ADDR' => '192.0.2.10']);
        $session = $this->app['session.store'];
        $session->start();
        $request->setLaravelSession($session);
        $this->app->instance('request', $request);

        return $request;
    }

    public function test_ca029_registra_inicio_y_cierre_con_usuario_fecha_e_ip(): void
    {
        $this->travelTo(now()->startOfSecond());
        $user = User::factory()->rentalManager()->create([
            'email' => 'auditoria@example.test', 'password' => Hash::make('ClaveSegura123'),
            'is_active' => true,
        ]);
        $request = $this->requestWithSession();
        $service = $this->app->make(AuthService::class);

        $service->login($user->email, 'ClaveSegura123', $request);
        $service->logout($user, $request);

        foreach (['auth.login', 'auth.logout'] as $action) {
            $log = AuditLog::query()->where('action', $action)->where('entity_id', $user->id)->sole();
            $this->assertSame($user->id, $log->user_id);
            $this->assertSame('192.0.2.10', $log->ip);
            $this->assertNotNull($log->created_at);
            $this->assertTrue($log->created_at->equalTo(now()));
        }
    }

    public function test_ca029_registra_acceso_fallido_con_correo_fecha_e_ip(): void
    {
        $this->travelTo(now()->startOfSecond());
        $request = $this->requestWithSession();
        $exception = null;

        try {
            $this->app->make(AuthService::class)->login('ausente@example.test', 'ClaveSegura123', $request);
        } catch (ValidationException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertGuest('web');
        $log = AuditLog::query()->where('action', 'auth.login_failed')->sole();
        $this->assertSame('ausente@example.test', $log->new_values['email']);
        $this->assertSame('invalid_credentials', $log->new_values['reason']);
        $this->assertSame('192.0.2.10', $log->ip);
        $this->assertNotNull($log->created_at);
        $this->assertTrue($log->created_at->equalTo(now()));
    }
}
