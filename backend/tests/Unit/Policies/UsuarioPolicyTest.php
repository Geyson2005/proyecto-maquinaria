<?php

namespace Tests\Unit\Policies;

use App\Enums\RolUsuario;
use App\Models\Usuario;
use App\Policies\UsuarioPolicy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(UsuarioPolicy::class)]
class UsuarioPolicyTest extends TestCase
{
    #[DataProvider('rolesProvider')]
    public function test_ca018_solo_administradores_pueden_gestionar_usuarios(RolUsuario $rol, bool $permitido): void
    {
        $policy = new UsuarioPolicy;
        $actor = (new Usuario)->forceFill(['rol' => $rol]);
        $destino = new Usuario;

        $this->assertSame($permitido, $policy->viewAny($actor));
        $this->assertSame($permitido, $policy->view($actor, $destino));
        $this->assertSame($permitido, $policy->create($actor));
        $this->assertSame($permitido, $policy->update($actor, $destino));
        $this->assertSame($permitido, $policy->cambiarEstado($actor, $destino));
    }

    public static function rolesProvider(): array
    {
        return [
            'administrador' => [RolUsuario::Administrador, true],
            'encargado' => [RolUsuario::EncargadoAlquileres, false],
            'técnico' => [RolUsuario::TecnicoMantenimiento, false],
            'asistente' => [RolUsuario::Asistente, false],
        ];
    }
}
