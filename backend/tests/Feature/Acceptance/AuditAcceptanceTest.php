<?php

namespace Tests\Feature\Acceptance;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;

class AuditAcceptanceTest extends AcceptanceTestCase
{
    use RefreshDatabase;

    private const AUDIT_URL = '/api/v1/audit-logs';

    #[DataProvider('rolesSinPermiso')]
    public function test_ca033_rol_sin_permiso_no_puede_consultar_la_auditoria(string $role): void
    {
        $admin = User::factory()->admin()->create();
        $actor = User::factory()->create(['role' => $role]);
        $log = $this->app->make(AuditService::class)->log('test.private', $admin, null, null, $admin);

        $response = $this->actingAs($actor, 'web')->getJson(self::AUDIT_URL);
        $response->assertForbidden()->assertJsonMissingPath('data');
        $response->assertJsonMissing(['action' => $log->action]);
    }

    public static function rolesSinPermiso(): array
    {
        return ['encargado' => ['rental_manager'], 'tecnico' => ['maintenance_technician']];
    }

    #[DataProvider('metodosDeEscritura')]
    public function test_ca035_api_rechaza_modificar_o_eliminar_auditoria(string $method): void
    {
        $admin = User::factory()->admin()->create();
        $log = $this->app->make(AuditService::class)->log('test.original', $admin, null, null, $admin);
        $original = $log->fresh()->getRawOriginal();
        $count = AuditLog::query()->count();

        
        $this->actingAs($admin, 'web')->getJson(self::AUDIT_URL)->assertOk();
        $response = $this->json($method, self::AUDIT_URL.'/'.$log->id, ['action' => 'test.alterada']);

        $this->assertContains($response->status(), [404, 405]);
        $this->assertDatabaseHas('audit_logs', ['id' => $log->id]);
        $this->assertSame($original, $log->fresh()->getRawOriginal());
        $this->assertSame($count, AuditLog::query()->count());
    }

    public static function metodosDeEscritura(): array
    {
        return ['put' => ['PUT'], 'patch' => ['PATCH'], 'delete' => ['DELETE']];
    }
}
