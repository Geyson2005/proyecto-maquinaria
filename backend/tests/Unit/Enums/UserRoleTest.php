<?php

namespace Tests\Unit\Enums;

use App\Enums\UserRole;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(UserRole::class)]
class UserRoleTest extends TestCase
{
    public function test_validar_valores_definidos_para_los_roles_de_usuario(): void
    {
        $this->assertSame(
            ['admin', 'rental_manager', 'maintenance_technician', 'assistant'],
            array_column(UserRole::cases(), 'value')
        );
    }

    #[DataProvider('labelsProvider')]
    public function test_validar_etiquetas_en_espanol_de_los_roles(UserRole $role, string $label): void
    {

        $this->assertSame($label, $role->label());
    }

    public static function labelsProvider(): array
    {
        return [
            'administrador' => [UserRole::Admin, 'Administrador'],
            'encargado' => [UserRole::RentalManager, 'Encargado de alquileres'],
            'técnico' => [UserRole::MaintenanceTechnician, 'Técnico de mantenimiento'],
            'asistente' => [UserRole::Assistant, 'Asistente (cuenta técnica)'],
        ];
    }

    public function test_ca012_roles_internos_excluyen_la_cuenta_del_asistente(): void
    {
        $this->assertSame(
            [UserRole::Admin, UserRole::RentalManager, UserRole::MaintenanceTechnician],
            UserRole::internal(),
        );
    }

    public function test_ca012_valores_internos_corresponden_a_los_roles_internos(): void
    {
        $this->assertSame(
            ['admin', 'rental_manager', 'maintenance_technician'],
            UserRole::internalValues(),
        );
    }
}
