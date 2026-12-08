<?php

namespace Tests\Unit\Policies;

use App\Enums\RolUsuario;
use App\Models\Reserva;
use App\Models\Usuario;
use App\Policies\ReservaPolicy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(ReservaPolicy::class)]
class ReservaPolicyTest extends TestCase
{
    #[DataProvider('roles')]
    public function test_ca105_solo_el_administrador_y_el_encargado_gestionan_reservas(RolUsuario $rol, bool $permitido): void
    {
        $politica = new ReservaPolicy;
        $usuario = (new Usuario)->forceFill(['rol' => $rol]);
        $reserva = new Reserva;

        $this->assertSame($permitido, $politica->viewAny($usuario));
        $this->assertSame($permitido, $politica->create($usuario));
        $this->assertSame($permitido, $politica->verCancelaciones($usuario));
        $this->assertSame($permitido, $politica->view($usuario, $reserva));
        $this->assertSame($permitido, $politica->cancelar($usuario, $reserva));
    }

    public static function roles(): array
    {
        return [
            'administrador' => [RolUsuario::Administrador, true],
            'encargado' => [RolUsuario::EncargadoAlquileres, true],
            'técnico' => [RolUsuario::TecnicoMantenimiento, false],
            'asistente' => [RolUsuario::Asistente, false],
        ];
    }
}
