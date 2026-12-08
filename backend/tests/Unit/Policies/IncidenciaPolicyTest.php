<?php

namespace Tests\Unit\Policies;

use App\Enums\RolUsuario;
use App\Models\Incidencia;
use App\Models\Usuario;
use App\Policies\IncidenciaPolicy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(IncidenciaPolicy::class)]
class IncidenciaPolicyTest extends TestCase
{
    #[DataProvider('roles')]
    public function test_ca161_permisos_de_lectura_registro_y_gestion_segun_el_rol(RolUsuario $rol, bool $interno, bool $gestiona): void
    {
        $politica = new IncidenciaPolicy;
        $usuario = (new Usuario)->forceFill(['rol' => $rol]);
        $incidencia = new Incidencia;

        $this->assertSame($interno, $politica->viewAny($usuario));
        $this->assertSame($interno, $politica->view($usuario, $incidencia));
        $this->assertSame($interno, $politica->create($usuario));
        $this->assertSame($gestiona, $politica->revisar($usuario, $incidencia));
        $this->assertSame($gestiona, $politica->resolver($usuario, $incidencia));
    }

    public static function roles(): array
    {
        return [
            'administrador' => [RolUsuario::Administrador, true, true],
            'encargado' => [RolUsuario::EncargadoAlquileres, true, false],
            'técnico' => [RolUsuario::TecnicoMantenimiento, true, true],
            'asistente' => [RolUsuario::Asistente, false, false],
        ];
    }
}
