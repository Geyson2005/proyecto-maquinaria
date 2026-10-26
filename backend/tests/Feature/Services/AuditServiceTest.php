<?php

namespace Tests\Feature\Services;

use App\Models\EquipmentCategory;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;
use App\Enums\UserRole;


class AuditServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): AuditService
    {
        return $this->app->make(AuditService::class);
    }
    
    private function persistedUser(): User
    {
        $user = new User;
        $user->forceFill([
            'name' => 'Ana',
            'email' => 'ana@example.test',
            'role' => UserRole::RentalManager,
            'is_active' => true,
            'password' => 'Clave12345',
            'remember_token' => 'token-secreto',
        ]);
        $user->syncOriginal();

        return $user;
    }

    public function test_ca027_registra_actor_entidad_valores_e_ip(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();

        $log = $this->service()->log('user.updated', $target, ['name' => 'A'], ['name' => 'B'], $admin);

        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('user', $log->entity_type);
        $this->assertSame($target->id, $log->entity_id);
        $this->assertSame(['name' => 'A'], $log->old_values);
        $this->assertSame(['name' => 'B'], $log->new_values);
        $this->assertSame(request()->ip(), $log->ip);
    }

    public function test_ca028_cambios_devuelve_valores_anteriores_y_nuevos_solo_de_campos_modificados(): void
    {
        $user = $this->persistedUser();
        $user->name = 'Beatriz';
        $user->role = UserRole::Admin;

        [$old, $new] = (new AuditService)->changes($user);

        $this->assertEquals(['name' => 'Ana', 'role' => 'rental_manager'], $old);
        $this->assertEquals(['name' => 'Beatriz', 'role' => 'admin'], $new);
    }

    public function test_ca030_no_guarda_campos_sensibles_en_la_auditoria(): void
    {
        $log = $this->service()->logEvent('test.event', 'test', null, [
            'password' => 'secreta',
            'remember_token' => 'abc',
            'name' => 'visible',
        ]);

        $this->assertSame(['name' => 'visible'], $log->fresh()->new_values);
    }

    public function test_ca030_registro_de_auditoria_se_revierte_con_la_transaccion(): void
    {
        $target = User::factory()->create();

        try {
            DB::transaction(function () use ($target): void {
                $this->service()->log('test.rolled_back', $target);

                throw new RuntimeException('Fallo forzado.');
            });
        } catch (RuntimeException) {
            
        }

        $this->assertDatabaseMissing('audit_logs', ['action' => 'test.rolled_back']);
    }

    
}