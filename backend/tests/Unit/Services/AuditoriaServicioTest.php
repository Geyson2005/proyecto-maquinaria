<?php

namespace Tests\Unit\Services;

use App\Enums\RolUsuario;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ServicioAuditoria::class)]
class AuditoriaServicioTest extends TestCase
{
    private function persistedUser(): Usuario
    {
        $usuario = new Usuario;
        $usuario->forceFill([
            'nombre' => 'Ana',
            'email' => 'ana@example.test',
            'rol' => RolUsuario::EncargadoAlquileres,
            'esta_activo' => true,
            'password' => 'Clave12345',
            'remember_token' => 'token-secreto',
        ]);
        $usuario->syncOriginal();

        return $usuario;
    }

    public function test_ca030_captura_de_valores_excluye_campos_sensibles(): void
    {
        $valores = (new ServicioAuditoria)->instantanea($this->persistedUser(), ['nombre', 'password', 'remember_token']);

        $this->assertSame(['nombre' => 'Ana'], $valores);
    }

    public function test_ca030_cambios_excluye_campos_sensibles(): void
    {
        $usuario = $this->persistedUser();
        $usuario->password = 'OtraClave456';

        [$anterior, $nuevo] = (new ServicioAuditoria)->cambios($usuario);

        $this->assertSame([], $anterior);
        $this->assertSame([], $nuevo);
    }
}
