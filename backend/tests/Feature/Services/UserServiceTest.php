<?php

namespace Tests\Feature\Services;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Users\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\Support\FailingAuditService;
use Tests\TestCase;


class UserServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private UserService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->service = $this->app->make(UserService::class);
    }

    public function test_ca015_crea_usuario_activo_con_contrasena_hasheada_y_auditoria(): void
    {
        $user = $this->service->create([
            'name' => 'Usuario Nuevo',
            'email' => 'nuevo@example.test',
            'role' => 'rental_manager',
            'password' => 'Clave12345',
        ], $this->admin);

        $this->assertSame(UserRole::RentalManager, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('Clave12345', $user->password));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.created',
            'entity_id' => $user->id,
            'user_id' => $this->admin->id,
        ]);
    }


    public function test_ca006_desactivar_revoca_sesiones_y_tokens_y_registra_auditoria(): void
    {
        $user = User::factory()->create();
        $user->createToken('prueba');
        DB::table('sessions')->insert([
            'id' => 'sesion-de-prueba',
            'user_id' => $user->id,
            'payload' => 'x',
            'last_activity' => time(),
        ]);

        $this->service->deactivate($user, $this->admin);

        $this->assertFalse($user->fresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesion-de-prueba']);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $log = AuditLog::query()->where('action', 'user.deactivated')->firstOrFail();
        $this->assertEquals(['is_active' => true], $log->old_values);
        $this->assertEquals(['is_active' => false], $log->new_values);
    }

    public function test_ca020_actualizacion_audita_solo_los_campos_modificados(): void
    {
        $user = User::factory()->rentalManager()->create(['name' => 'Antes']);

        $this->service->update($user, [
            'name' => 'Después',
            'email' => $user->email,
            'role' => 'rental_manager',
        ], $this->admin);

        $log = AuditLog::query()->where('action', 'user.updated')->firstOrFail();

        $this->assertEquals(['name' => 'Antes'], $log->old_values);
        $this->assertEquals(['name' => 'Después'], $log->new_values);
    }

    public function test_ca022_desactivar_revoca_sesiones_y_tokens_y_registra_auditoria(): void
    {
        $user = User::factory()->create();
        $user->createToken('prueba');
        DB::table('sessions')->insert([
            'id' => 'sesion-de-prueba',
            'user_id' => $user->id,
            'payload' => 'x',
            'last_activity' => time(),
        ]);

        $this->service->deactivate($user, $this->admin);

        $this->assertFalse($user->fresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesion-de-prueba']);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $log = AuditLog::query()->where('action', 'user.deactivated')->firstOrFail();
        $this->assertEquals(['is_active' => true], $log->old_values);
        $this->assertEquals(['is_active' => false], $log->new_values);
    }

    public function test_ca023_impide_cambiar_el_rol_del_ultimo_administrador_activo(): void
    {
        try {
            $this->service->update($this->admin, [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'role' => 'rental_manager',
            ], $this->admin);

            $this->fail('Debía rechazarse el cambio de rol del último administrador.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('LAST_ADMINISTRATOR', $e->render()->getData(true)['code']);
        }

        $this->assertSame('admin', $this->admin->fresh()->role->value);
    }

    public function test_ca023_impide_desactivar_al_ultimo_administrador_activo(): void
    {
        $this->expectException(BusinessRuleException::class);

        $this->service->deactivate($this->admin, $this->admin);
    }

    public function test_ca024_activa_al_usuario_y_registra_auditoria(): void
    {
        $user = User::factory()->inactive()->create();

        $this->service->activate($user, $this->admin);

        $this->assertTrue($user->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.activated', 'entity_id' => $user->id]);
    }

    
}