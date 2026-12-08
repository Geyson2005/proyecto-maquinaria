<?php

namespace Tests\Unit\Enums;

use App\Enums\RolUsuario;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(RolUsuario::class)]
class UsuarioRolTest extends TestCase
{
    public function test_validar_valores_definidos_para_los_roles_de_usuario(): void
    {
        $this->assertSame(
            ['administrador', 'encargado_alquileres', 'tecnico_mantenimiento', 'asistente'],
            array_column(RolUsuario::cases(), 'value')
        );
    }

    #[DataProvider('labelsProvider')]
    public function test_validar_etiquetas_en_espanol_de_los_roles(RolUsuario $rol, string $etiqueta): void
    {

        $this->assertSame($etiqueta, $rol->etiqueta());
    }

    public static function labelsProvider(): array
    {
        return [
            'administrador' => [RolUsuario::Administrador, 'Administrador'],
            'encargado' => [RolUsuario::EncargadoAlquileres, 'Encargado de alquileres'],
            'técnico' => [RolUsuario::TecnicoMantenimiento, 'Técnico de mantenimiento'],
            'asistente' => [RolUsuario::Asistente, 'Asistente (cuenta técnica)'],
        ];
    }

    public function test_ca012_roles_internos_excluyen_la_cuenta_del_asistente(): void
    {
        $this->assertSame(
            [RolUsuario::Administrador, RolUsuario::EncargadoAlquileres, RolUsuario::TecnicoMantenimiento],
            RolUsuario::interno(),
        );
    }

    public function test_ca012_valores_internos_corresponden_a_los_roles_internos(): void
    {
        $this->assertSame(
            ['administrador', 'encargado_alquileres', 'tecnico_mantenimiento'],
            RolUsuario::valoresInternos(),
        );
    }
}
