<?php

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Policies\UserPolicy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;


#[CoversClass(UserPolicy::class)]
class UserPolicyTest extends TestCase
{
    #[DataProvider('rolesProvider')]
    public function test_ca018_solo_administradores_pueden_gestionar_usuarios(UserRole $role, bool $allowed): void
    {
        $policy = new UserPolicy;
        $actor = (new User)->forceFill(['role' => $role]);
        $target = new User;

        $this->assertSame($allowed, $policy->viewAny($actor));
        $this->assertSame($allowed, $policy->view($actor, $target));
        $this->assertSame($allowed, $policy->create($actor));
        $this->assertSame($allowed, $policy->update($actor, $target));
        $this->assertSame($allowed, $policy->changeStatus($actor, $target));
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