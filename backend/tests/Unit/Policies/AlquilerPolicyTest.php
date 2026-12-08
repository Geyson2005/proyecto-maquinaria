<?php

namespace Tests\Unit\Policies;

use App\Enums\RolUsuario;
use App\Models\Alquiler;
use App\Models\Usuario;
use App\Policies\AlquilerPolicy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(AlquilerPolicy::class)]
class AlquilerPolicyTest extends TestCase
{
    #[DataProvider('roles')]
    public function test_ca121_solo_el_administrador_y_el_encargado_gestionan_alquileres(RolUsuario $rol, bool $permitido): void
    {
        $politica = new AlquilerPolicy;
        $usuario = (new Usuario)->forceFill(['rol' => $rol]);
        $alquiler = new Alquiler;

        $this->assertSame($permitido, $politica->viewAny($usuario));
        $this->assertSame($permitido, $politica->create($usuario));

        foreach (['view', 'cancelar', 'entregar', 'registrarDevolucion'] as $habilidad) {
            $this->assertSame($permitido, $politica->{$habilidad}($usuario, $alquiler), $habilidad);
        }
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
