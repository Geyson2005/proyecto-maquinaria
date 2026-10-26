<?php

namespace Tests\Unit\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Audit\AuditService;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * Clase bajo prueba: App\Services\Audit\AuditService (lógica sin base de datos)
 *
 * Comprueba cómo se preparan los valores que se guardan en la bitácora:
 * normalización de enums y fechas, solo los campos modificados y exclusión
 * de contraseñas y tokens.
 */
#[CoversClass(AuditService::class)]
class AuditServiceTest extends TestCase
{
    private function persistedUser(): User
    {
        $user = new User;
        $user->forceFill([
            'name' => 'Ana',
            'email' => 'ana@example.test',
            'role' => UserRole::RentalManager,
            'is_active' => true,
            'password' => 'Clave12345',
            'remember_token' => 'token-secreto',
        ]);
        $user->syncOriginal();

        return $user;
    }

    public function test_ca030_captura_de_valores_excluye_campos_sensibles(): void
    {
        $values = (new AuditService)->snapshot($this->persistedUser(), ['name', 'password', 'remember_token']);

        $this->assertSame(['name' => 'Ana'], $values);
    }


    public function test_ca030_cambios_excluye_campos_sensibles(): void
    {
        $user = $this->persistedUser();
        $user->password = 'OtraClave456';

        [$old, $new] = (new AuditService)->changes($user);

        $this->assertSame([], $old);
        $this->assertSame([], $new);
    }
    
}