<?php

namespace Tests\Unit\Policies;

use App\Enums\RolUsuario;
use App\Models\SolicitudAlquiler;
use App\Models\Usuario;
use App\Policies\SolicitudAlquilerPolicy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(SolicitudAlquilerPolicy::class)]
class AlquilerSolicitudPolicyTest extends TestCase
{
    #[DataProvider('roles')]
    public function test_ca099_solo_el_administrador_y_el_encargado_gestionan_solicitudes(RolUsuario $rol, bool $permitido): void
    {
        $politica = new SolicitudAlquilerPolicy;
        $usuario = (new Usuario)->forceFill(['rol' => $rol]);
        $solicitud = new SolicitudAlquiler;

        $this->assertSame($permitido, $politica->viewAny($usuario));
        $this->assertSame($permitido, $politica->create($usuario));

        foreach (['view', 'update', 'aprobar', 'rechazar', 'cancelar', 'cotizar'] as $habilidad) {
            $this->assertSame($permitido, $politica->{$habilidad}($usuario, $solicitud), $habilidad);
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
