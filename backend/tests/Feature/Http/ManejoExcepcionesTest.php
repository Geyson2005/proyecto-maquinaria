<?php

namespace Tests\Feature\Http;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManejoExcepcionesTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca010_peticion_sin_autenticacion_devuelve_401_en_json(): void
    {
        $this->getJson('/api/v1/autenticacion/yo')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'No autenticado.', 'codigo' => 'UNAUTHENTICATED']);
    }

    public function test_ca014_roles_sin_permiso_reciben_403_en_json(): void
    {
        $this->actingAs(Usuario::factory()->tecnico()->create())
            ->getJson('/api/v1/usuarios')
            ->assertForbidden()
            ->assertExactJson([
                'message' => 'No tiene permisos para realizar esta acción.',
                'codigo' => 'FORBIDDEN',
            ]);
    }
}
