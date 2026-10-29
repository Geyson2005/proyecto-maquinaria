<?php

namespace Tests\Feature\Acceptance;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;

class UserAcceptanceTest extends AcceptanceTestCase
{
    use RefreshDatabase;

    // Contrato HTTP propuesto. Confirmar PUT/PATCH en routes/api.php.
    private const UPDATE_METHOD = 'PUT';

    private const USERS_URL = '/api/v1/users';

    #[DataProvider('camposObligatorios')]
    public function test_ca021_edicion_con_campo_obligatorio_vacio_conserva_el_usuario(string $campo): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->rentalManager()->create();
        $original = $user->fresh()->getRawOriginal();
        $logs = DB::table('audit_logs')->count();

        $data = ['name' => $user->name, 'email' => $user->email, 'role' => 'rental_manager'];
        $data[$campo] = '';

        $this->actingAs($admin, 'web')
            ->json(self::UPDATE_METHOD, self::USERS_URL.'/'.$user->id, $data)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$campo]);

        $this->assertSame($original, $user->fresh()->getRawOriginal());
        $this->assertSame($logs, DB::table('audit_logs')->count());
    }

    public static function camposObligatorios(): array
    {
        return ['nombre' => ['name'], 'correo' => ['email'], 'rol' => ['role']];
    }

    public function test_ca021_edicion_con_correo_duplicado_conserva_el_usuario(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->rentalManager()->create();
        $other = User::factory()->create();
        $original = $user->fresh()->getRawOriginal();
        $logs = DB::table('audit_logs')->count();

        $this->actingAs($admin, 'web')
            ->json(self::UPDATE_METHOD, self::USERS_URL.'/'.$user->id, [
                'name' => 'Nombre que no debe guardarse',
                'email' => $other->email,
                'role' => 'rental_manager',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->assertSame($original, $user->fresh()->getRawOriginal());
        $this->assertSame($logs, DB::table('audit_logs')->count());
    }

    // Control positivo: evita considerar suficiente una validacion que rechace todo.
    public function test_ca020_edicion_valida_permite_conservar_el_correo_propio(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->rentalManager()->create();

        $this->actingAs($admin, 'web')
            ->json(self::UPDATE_METHOD, self::USERS_URL.'/'.$user->id, [
                'name' => 'Nombre Actualizado',
                'email' => $user->email,
                'role' => 'rental_manager',
            ])->assertSuccessful();

        $this->assertSame('Nombre Actualizado', $user->fresh()->name);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.updated', 'entity_id' => $user->id]);
    }

    #[DataProvider('rolesSinPermiso')]
    public function test_ca018_rol_sin_permiso_recibe_403_y_no_crea_usuarios(string $role): void
    {
        $actor = User::factory()->create(['role' => $role]);
        $count = User::query()->count();

        $this->actingAs($actor, 'web')->postJson(self::USERS_URL, [
            'name' => 'Usuario No Autorizado',
            'email' => 'nuevo@example.test',
            'role' => 'rental_manager',
            'password' => 'ClaveSegura123',
        ])->assertForbidden();

        $this->assertDatabaseCount('users', $count);
        $this->assertDatabaseMissing('users', ['email' => 'nuevo@example.test']);
    }

    public static function rolesSinPermiso(): array
    {
        return ['encargado' => ['rental_manager'], 'tecnico' => ['maintenance_technician']];
    }
}
