<?php

namespace Tests\Feature\Services;

use App\Enums\RolUsuario;
use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Services\Users\ServicioUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsuarioServicioTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $administracion;

    private ServicioUsuario $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->administracion = Usuario::factory()->administrador()->create();
        $this->servicio = $this->app->make(ServicioUsuario::class);
    }

    public function test_ca015_crea_usuario_activo_con_contrasena_hasheada_y_auditoria(): void
    {
        $usuario = $this->servicio->crear([
            'nombre' => 'Usuario Nuevo',
            'email' => 'nuevo@example.test',
            'rol' => 'encargado_alquileres',
            'password' => 'Clave12345',
        ], $this->administracion);

        $this->assertSame(RolUsuario::EncargadoAlquileres, $usuario->rol);
        $this->assertTrue($usuario->esta_activo);
        $this->assertTrue(Hash::check('Clave12345', $usuario->password));
        $this->assertDatabaseHas('registros_auditoria', [
            'accion' => 'usuario.creado',
            'entidad_id' => $usuario->id,
            'usuario_id' => $this->administracion->id,
        ]);
    }

    public function test_ca006_desactivar_revoca_sesiones_y_tokens_y_registra_auditoria(): void
    {
        $usuario = Usuario::factory()->create();
        $usuario->createToken('prueba');
        DB::table('sessions')->insert([
            'id' => 'sesion-de-prueba',
            'user_id' => $usuario->id,
            'payload' => 'x',
            'last_activity' => time(),
        ]);

        $this->servicio->desactivar($usuario, $this->administracion);

        $this->assertFalse($usuario->fresh()->esta_activo);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesion-de-prueba']);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $registro = RegistroAuditoria::query()->where('accion', 'usuario.desactivado')->firstOrFail();
        $this->assertEquals(['esta_activo' => true], $registro->valores_anteriores);
        $this->assertEquals(['esta_activo' => false], $registro->valores_nuevos);
    }

    public function test_ca020_actualizacion_audita_solo_los_campos_modificados(): void
    {
        $usuario = Usuario::factory()->encargadoAlquileres()->create(['nombre' => 'Antes']);

        $this->servicio->actualizar($usuario, [
            'nombre' => 'Después',
            'email' => $usuario->email,
            'rol' => 'encargado_alquileres',
        ], $this->administracion);

        $registro = RegistroAuditoria::query()->where('accion', 'usuario.actualizado')->firstOrFail();

        $this->assertEquals(['nombre' => 'Antes'], $registro->valores_anteriores);
        $this->assertEquals(['nombre' => 'Después'], $registro->valores_nuevos);
    }

    public function test_ca022_desactivar_revoca_sesiones_y_tokens_y_registra_auditoria(): void
    {
        $usuario = Usuario::factory()->create();
        $usuario->createToken('prueba');
        DB::table('sessions')->insert([
            'id' => 'sesion-de-prueba',
            'user_id' => $usuario->id,
            'payload' => 'x',
            'last_activity' => time(),
        ]);

        $this->servicio->desactivar($usuario, $this->administracion);

        $this->assertFalse($usuario->fresh()->esta_activo);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesion-de-prueba']);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $registro = RegistroAuditoria::query()->where('accion', 'usuario.desactivado')->firstOrFail();
        $this->assertEquals(['esta_activo' => true], $registro->valores_anteriores);
        $this->assertEquals(['esta_activo' => false], $registro->valores_nuevos);
    }

    public function test_ca023_impide_cambiar_el_rol_del_ultimo_administrador_activo(): void
    {
        try {
            $this->servicio->actualizar($this->administracion, [
                'nombre' => $this->administracion->nombre,
                'email' => $this->administracion->email,
                'rol' => 'encargado_alquileres',
            ], $this->administracion);

            $this->fail('Debía rechazarse el cambio de rol del último administrador.');
        } catch (ExcepcionReglaNegocio $e) {
            $this->assertSame('ULTIMO_ADMINISTRADOR', $e->render()->getData(true)['codigo']);
        }

        $this->assertSame('administrador', $this->administracion->fresh()->rol->value);
    }

    public function test_ca023_impide_desactivar_al_ultimo_administrador_activo(): void
    {
        $this->expectException(ExcepcionReglaNegocio::class);

        $this->servicio->desactivar($this->administracion, $this->administracion);
    }

    public function test_ca024_activa_al_usuario_y_registra_auditoria(): void
    {
        $usuario = Usuario::factory()->inactivo()->create();

        $this->servicio->activar($usuario, $this->administracion);

        $this->assertTrue($usuario->fresh()->esta_activo);
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'usuario.activado', 'entidad_id' => $usuario->id]);
    }
}
