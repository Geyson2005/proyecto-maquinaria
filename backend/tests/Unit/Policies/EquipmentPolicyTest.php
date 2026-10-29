<?php

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\Equipment;
use App\Models\User;
use App\Policies\EquipmentPolicy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Clase bajo prueba: App\Policies\EquipmentPolicy
 *
 * Comprueba que los tres roles internos consultan equipos, historial, disponibilidad
 * y adjuntos, que solo el Administrador crea, modifica, cambia el estado y adjunta
 * archivos, y que la cuenta del asistente no tiene acceso.
 */
#[CoversClass(EquipmentPolicy::class)]
class EquipmentPolicyTest extends TestCase
{
    #[DataProvider('roles')]
    public function test_ca061_ca063_permisos_de_lectura_y_escritura_segun_el_rol(UserRole $rol, bool $puedeLeer, bool $puedeEscribir): void
    {
        $politica = new EquipmentPolicy;
        $usuario = (new User)->forceFill(['role' => $rol]);
        $equipo = new Equipment;

        $this->assertSame($puedeLeer, $politica->viewAny($usuario));
        $this->assertSame($puedeLeer, $politica->view($usuario, $equipo));
        $this->assertSame($puedeLeer, $politica->viewHistory($usuario, $equipo));
        $this->assertSame($puedeLeer, $politica->viewAvailability($usuario, $equipo));
        $this->assertSame($puedeLeer, $politica->viewFiles($usuario, $equipo));

        $this->assertSame($puedeEscribir, $politica->create($usuario));
        $this->assertSame($puedeEscribir, $politica->update($usuario, $equipo));
        $this->assertSame($puedeEscribir, $politica->changeStatus($usuario, $equipo));
        $this->assertSame($puedeEscribir, $politica->uploadFile($usuario, $equipo));
    }


    public static function roles(): array
    {
        return [
            'administrador' => [UserRole::Admin, true, true],
            'encargado' => [UserRole::RentalManager, true, false],
            'técnico' => [UserRole::MaintenanceTechnician, true, false],
            'asistente' => [UserRole::Assistant, false, false],
        ];
    }

    public function test_un_usuario_sin_rol_no_tiene_ningun_permiso(): void
    {
        $politica = new EquipmentPolicy;

        $this->assertFalse($politica->viewAny(new User));
        $this->assertFalse($politica->create(new User));
    }
}