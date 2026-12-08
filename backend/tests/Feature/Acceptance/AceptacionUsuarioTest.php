<?php

namespace Tests\Feature\Acceptance;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;

class AceptacionUsuarioTest extends AceptacionTestCase
{
    use RefreshDatabase;

    // Contrato HTTP propuesto. Confirmar PUT/PATCH en routes/api.php.
    private const UPDATE_METHOD = 'PUT';

    private const USERS_URL = '/api/v1/usuarios';

    #[DataProvider('camposObligatorios')]
    public function test_ca021_edicion_con_campo_obligatorio_vacio_conserva_el_usuario(string $campo): void
    {
        $administracion = Usuario::factory()->administrador()->create();
        $usuario = Usuario::factory()->encargadoAlquileres()->create();
        $original = $usuario->fresh()->getRawOriginal();
        $registros = DB::table('registros_auditoria')->count();

        $datos = ['nombre' => $usuario->nombre, 'email' => $usuario->email, 'rol' => 'encargado_alquileres'];
        $datos[$campo] = '';

        $this->actingAs($administracion, 'web')
            ->json(self::UPDATE_METHOD, self::USERS_URL.'/'.$usuario->id, $datos)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$campo]);

        $this->assertSame($original, $usuario->fresh()->getRawOriginal());
        $this->assertSame($registros, DB::table('registros_auditoria')->count());
    }

    public static function camposObligatorios(): array
    {
        return ['nombre' => ['nombre'], 'correo' => ['email'], 'rol' => ['rol']];
    }

    public function test_ca021_edicion_con_correo_duplicado_conserva_el_usuario(): void
    {
        $administracion = Usuario::factory()->administrador()->create();
        $usuario = Usuario::factory()->encargadoAlquileres()->create();
        $otro = Usuario::factory()->create();
        $original = $usuario->fresh()->getRawOriginal();
        $registros = DB::table('registros_auditoria')->count();

        $this->actingAs($administracion, 'web')
            ->json(self::UPDATE_METHOD, self::USERS_URL.'/'.$usuario->id, [
                'nombre' => 'Nombre que no debe guardarse',
                'email' => $otro->email,
                'rol' => 'encargado_alquileres',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->assertSame($original, $usuario->fresh()->getRawOriginal());
        $this->assertSame($registros, DB::table('registros_auditoria')->count());
    }

    // Control positivo: evita considerar suficiente una validacion que rechace todo.
    public function test_ca020_edicion_valida_permite_conservar_el_correo_propio(): void
    {
        $administracion = Usuario::factory()->administrador()->create();
        $usuario = Usuario::factory()->encargadoAlquileres()->create();

        $this->actingAs($administracion, 'web')
            ->json(self::UPDATE_METHOD, self::USERS_URL.'/'.$usuario->id, [
                'nombre' => 'Nombre Actualizado',
                'email' => $usuario->email,
                'rol' => 'encargado_alquileres',
            ])->assertSuccessful();

        $this->assertSame('Nombre Actualizado', $usuario->fresh()->nombre);
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'usuario.actualizado', 'entidad_id' => $usuario->id]);
    }

    #[DataProvider('rolesSinPermiso')]
    public function test_ca018_rol_sin_permiso_recibe_403_y_no_crea_usuarios(string $rol): void
    {
        $actor = Usuario::factory()->create(['rol' => $rol]);
        $cantidad = Usuario::query()->count();

        $this->actingAs($actor, 'web')->postJson(self::USERS_URL, [
            'nombre' => 'Usuario No Autorizado',
            'email' => 'nuevo@example.test',
            'rol' => 'encargado_alquileres',
            'password' => 'ClaveSegura123',
        ])->assertForbidden();

        $this->assertDatabaseCount('users', $cantidad);
        $this->assertDatabaseMissing('users', ['email' => 'nuevo@example.test']);
    }

    public static function rolesSinPermiso(): array
    {
        return ['encargado' => ['encargado_alquileres'], 'tecnico' => ['tecnico_mantenimiento']];
    }
}
