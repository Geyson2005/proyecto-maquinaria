<?php

namespace Tests\Feature\Services;

use App\Enums\RolUsuario;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class AuditoriaServicioTest extends TestCase
{
    use RefreshDatabase;

    private function service(): ServicioAuditoria
    {
        return $this->app->make(ServicioAuditoria::class);
    }

    private function persistedUser(): Usuario
    {
        $usuario = new Usuario;
        $usuario->forceFill([
            'nombre' => 'Ana',
            'email' => 'ana@example.test',
            'rol' => RolUsuario::EncargadoAlquileres,
            'esta_activo' => true,
            'password' => 'Clave12345',
            'remember_token' => 'token-secreto',
        ]);
        $usuario->syncOriginal();

        return $usuario;
    }

    public function test_ca027_registra_actor_entidad_valores_e_ip(): void
    {
        $administracion = Usuario::factory()->administrador()->create();
        $destino = Usuario::factory()->create();

        $registro = $this->service()->registrar('usuario.actualizado', $destino, ['nombre' => 'A'], ['nombre' => 'B'], $administracion);

        $this->assertSame($administracion->id, $registro->usuario_id);
        $this->assertSame('usuario', $registro->tipo_entidad);
        $this->assertSame($destino->id, $registro->entidad_id);
        $this->assertSame(['nombre' => 'A'], $registro->valores_anteriores);
        $this->assertSame(['nombre' => 'B'], $registro->valores_nuevos);
        $this->assertSame(request()->ip(), $registro->ip);
    }

    public function test_ca028_cambios_devuelve_valores_anteriores_y_nuevos_solo_de_campos_modificados(): void
    {
        $usuario = $this->persistedUser();
        $usuario->nombre = 'Beatriz';
        $usuario->rol = RolUsuario::Administrador;

        [$anterior, $nuevo] = (new ServicioAuditoria)->cambios($usuario);

        $this->assertEquals(['nombre' => 'Ana', 'rol' => 'encargado_alquileres'], $anterior);
        $this->assertEquals(['nombre' => 'Beatriz', 'rol' => 'administrador'], $nuevo);
    }

    public function test_ca030_no_guarda_campos_sensibles_en_la_auditoria(): void
    {
        $registro = $this->service()->registrarEvento('test.event', 'test', null, [
            'password' => 'secreta',
            'remember_token' => 'abc',
            'nombre' => 'visible',
        ]);

        $this->assertSame(['nombre' => 'visible'], $registro->fresh()->valores_nuevos);
    }

    public function test_ca030_registro_de_auditoria_se_revierte_con_la_transaccion(): void
    {
        $destino = Usuario::factory()->create();

        try {
            DB::transaction(function () use ($destino): void {
                $this->service()->registrar('test.rolled_back', $destino);

                throw new RuntimeException('Fallo forzado.');
            });
        } catch (RuntimeException) {

        }

        $this->assertDatabaseMissing('registros_auditoria', ['accion' => 'test.rolled_back']);
    }
}
