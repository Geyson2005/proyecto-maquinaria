<?php

namespace Tests\Feature\Http;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;


class ExceptionHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca010_peticion_sin_autenticacion_devuelve_401_en_json(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'No autenticado.', 'code' => 'UNAUTHENTICATED']);
    }

    public function test_ca014_roles_sin_permiso_reciben_403_en_json(): void
    {
        $this->actingAs(User::factory()->technician()->create())
            ->getJson('/api/v1/users')
            ->assertForbidden()
            ->assertExactJson([
                'message' => 'No tiene permisos para realizar esta acción.',
                'code' => 'FORBIDDEN',
            ]);
    }

    

}