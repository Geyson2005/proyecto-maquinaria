<?php

namespace Tests\Feature\Http\Middleware;

use App\Http\Middleware\EnsureUserIsActive;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;


#[CoversClass(EnsureUserIsActive::class)]
class EnsureUserIsActiveTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/auth/me';

    

    public function test_ca006_usuario_desactivado_recibe_401_con_codigo_de_cuenta_desactivada(): void
    {
        $this->actingAs(User::factory()->inactive()->create())
            ->getJson(self::URL)
            ->assertUnauthorized()
            ->assertJsonPath('code', 'ACCOUNT_DISABLED');
    }

    public function test_ca007_sesion_de_usuario_desactivado_se_cierra(): void
    {
        $this->actingAs(User::factory()->inactive()->create())
            ->getJson(self::URL)
            ->assertUnauthorized();

        $this->assertGuest('web');
    }

    public function test_ca010_autenticacion_rechaza_invitados_antes_del_middleware(): void
    {
        $this->getJson(self::URL)
            ->assertUnauthorized()
            ->assertJsonPath('code', 'UNAUTHENTICATED');
    }
}