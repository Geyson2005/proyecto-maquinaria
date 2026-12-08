<?php

namespace Tests\Unit\Policies;

use App\Enums\RolUsuario;
use App\Models\Usuario;
use App\Policies\RegistroAuditoriaPolicy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(RegistroAuditoriaPolicy::class)]
class AuditoriaRegistroPolicyTest extends TestCase
{
    #[DataProvider('rolesProvider')]
    public function test_ca033_solo_administradores_pueden_consultar_la_auditoria(RolUsuario $rol, bool $permitido): void
    {
        $actor = (new Usuario)->forceFill(['rol' => $rol]);

        $this->assertSame($permitido, (new RegistroAuditoriaPolicy)->viewAny($actor));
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
