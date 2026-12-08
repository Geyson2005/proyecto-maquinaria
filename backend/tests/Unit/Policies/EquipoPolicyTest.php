<?php

namespace Tests\Unit\Policies;

use App\Enums\RolUsuario;
use App\Models\Equipo;
use App\Models\Usuario;
use App\Policies\EquipoPolicy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(EquipoPolicy::class)]
class EquipoPolicyTest extends TestCase
{
    #[DataProvider('roles')]
    public function test_ca061_ca063_permisos_de_lectura_y_escritura_segun_el_rol(RolUsuario $rol, bool $puedeLeer, bool $puedeEscribir): void
    {
        $politica = new EquipoPolicy;
        $usuario = (new Usuario)->forceFill(['rol' => $rol]);
        $equipo = new Equipo;

        $this->assertSame($puedeLeer, $politica->viewAny($usuario));
        $this->assertSame($puedeLeer, $politica->view($usuario, $equipo));
        $this->assertSame($puedeLeer, $politica->verHistorial($usuario, $equipo));
        $this->assertSame($puedeLeer, $politica->verDisponibilidad($usuario, $equipo));
        $this->assertSame($puedeLeer, $politica->verArchivos($usuario, $equipo));

        $this->assertSame($puedeEscribir, $politica->create($usuario));
        $this->assertSame($puedeEscribir, $politica->update($usuario, $equipo));
        $this->assertSame($puedeEscribir, $politica->cambiarEstado($usuario, $equipo));
        $this->assertSame($puedeEscribir, $politica->subirArchivo($usuario, $equipo));
    }

    public static function roles(): array
    {
        return [
            'administrador' => [RolUsuario::Administrador, true, true],
            'encargado' => [RolUsuario::EncargadoAlquileres, true, false],
            'técnico' => [RolUsuario::TecnicoMantenimiento, true, false],
            'asistente' => [RolUsuario::Asistente, false, false],
        ];
    }

    public function test_un_usuario_sin_rol_no_tiene_ningun_permiso(): void
    {
        $politica = new EquipoPolicy;

        $this->assertFalse($politica->viewAny(new Usuario));
        $this->assertFalse($politica->create(new Usuario));
    }
}
