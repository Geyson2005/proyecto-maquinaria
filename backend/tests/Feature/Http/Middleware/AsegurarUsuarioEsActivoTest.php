<?php

namespace Tests\Feature\Http\Middleware;

use App\Http\Middleware\AsegurarUsuarioEsActivo;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(AsegurarUsuarioEsActivo::class)]
class AsegurarUsuarioEsActivoTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/autenticacion/yo';

    public function test_ca006_usuario_desactivado_recibe_401_con_codigo_de_cuenta_desactivada(): void
    {
        $this->actingAs(Usuario::factory()->inactivo()->create())
            ->getJson(self::URL)
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'CUENTA_DESACTIVADA');
    }

    public function test_ca007_sesion_de_usuario_desactivado_se_cierra(): void
    {
        $this->actingAs(Usuario::factory()->inactivo()->create())
            ->getJson(self::URL)
            ->assertUnauthorized();

        $this->assertGuest('web');
    }

    public function test_ca010_autenticacion_rechaza_invitados_antes_del_middleware(): void
    {
        $this->getJson(self::URL)
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'UNAUTHENTICATED');
    }
}
