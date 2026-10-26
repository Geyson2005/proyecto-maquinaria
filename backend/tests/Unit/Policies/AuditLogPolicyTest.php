<?php

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Policies\AuditLogPolicy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;


#[CoversClass(AuditLogPolicy::class)]
class AuditLogPolicyTest extends TestCase
{
    #[DataProvider('rolesProvider')]
    public function test_ca033_solo_administradores_pueden_consultar_la_auditoria(UserRole $role, bool $allowed): void
    {
        $actor = (new User)->forceFill(['role' => $role]);

        $this->assertSame($allowed, (new AuditLogPolicy)->viewAny($actor));
    }

    public static function rolesProvider(): array
    {
        return [
            'administrador' => [UserRole::Admin, true],
            'encargado' => [UserRole::RentalManager, false],
            'técnico' => [UserRole::MaintenanceTechnician, false],
            'asistente' => [UserRole::Assistant, false],
        ];
    }

}