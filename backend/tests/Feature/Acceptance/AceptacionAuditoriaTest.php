<?php

namespace Tests\Feature\Acceptance;

use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;

class AceptacionAuditoriaTest extends AceptacionTestCase
{
    use RefreshDatabase;

    private const AUDIT_URL = '/api/v1/auditoria';

    #[DataProvider('rolesSinPermiso')]
    public function test_ca033_rol_sin_permiso_no_puede_consultar_la_auditoria(string $rol): void
    {
        $administracion = Usuario::factory()->administrador()->create();
        $actor = Usuario::factory()->create(['rol' => $rol]);
        $registro = $this->app->make(ServicioAuditoria::class)->registrar('test.private', $administracion, null, null, $administracion);

        $respuesta = $this->actingAs($actor, 'web')->getJson(self::AUDIT_URL);
        $respuesta->assertForbidden()->assertJsonMissingPath('data');
        $respuesta->assertJsonMissing(['accion' => $registro->accion]);
    }

    public static function rolesSinPermiso(): array
    {
        return ['encargado' => ['encargado_alquileres'], 'tecnico' => ['tecnico_mantenimiento']];
    }

    #[DataProvider('metodosDeEscritura')]
    public function test_ca035_api_rechaza_modificar_o_eliminar_auditoria(string $method): void
    {
        $administracion = Usuario::factory()->administrador()->create();
        $registro = $this->app->make(ServicioAuditoria::class)->registrar('test.original', $administracion, null, null, $administracion);
        $original = $registro->fresh()->getRawOriginal();
        $cantidad = RegistroAuditoria::query()->count();

        $this->actingAs($administracion, 'web')->getJson(self::AUDIT_URL)->assertOk();
        $respuesta = $this->json($method, self::AUDIT_URL.'/'.$registro->id, ['accion' => 'test.alterada']);

        $this->assertContains($respuesta->status(), [404, 405]);
        $this->assertDatabaseHas('registros_auditoria', ['id' => $registro->id]);
        $this->assertSame($original, $registro->fresh()->getRawOriginal());
        $this->assertSame($cantidad, RegistroAuditoria::query()->count());
    }

    public static function metodosDeEscritura(): array
    {
        return ['put' => ['PUT'], 'patch' => ['PATCH'], 'delete' => ['DELETE']];
    }
}
