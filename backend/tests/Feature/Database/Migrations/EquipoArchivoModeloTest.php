<?php

namespace Tests\Feature\Database\Migrations;

use App\Models\ArchivoEquipo;
use App\Models\Equipo;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipoArchivoModeloTest extends TestCase
{
    use RefreshDatabase;

    private function adjunto(Equipo $equipo, Usuario $usuario): ArchivoEquipo
    {
        return ArchivoEquipo::create([
            'equipo_id' => $equipo->id,
            'clase' => 'documento',
            'ruta' => "equipos/{$equipo->id}/manual.pdf",
            'nombre_original' => 'manual.pdf',
            'mime' => 'application/pdf',
            'tamano' => 4096,
            'subido_por' => $usuario->id,
        ]);
    }

    public function test_ca067_pertenece_a_su_equipo_y_al_usuario_que_lo_adjunto(): void
    {
        $equipo = Equipo::factory()->create();
        $usuario = Usuario::factory()->administrador()->create();

        $adjunto = $this->adjunto($equipo, $usuario);

        $this->assertTrue($adjunto->equipos->is($equipo));
        $this->assertTrue($adjunto->responsableSubida->is($usuario));
    }

    public function test_ca067_un_equipo_tiene_muchos_adjuntos(): void
    {
        $equipo = Equipo::factory()->create();
        $usuario = Usuario::factory()->administrador()->create();

        $this->adjunto($equipo, $usuario);
        $this->adjunto($equipo, $usuario);
        $this->adjunto(Equipo::factory()->create(), $usuario);

        $this->assertCount(2, $equipo->archivos);
    }

    public function test_ca067_el_tamano_se_guarda_y_se_lee_como_entero(): void
    {
        $adjunto = $this->adjunto(Equipo::factory()->create(), Usuario::factory()->administrador()->create());

        $this->assertSame(4096, $adjunto->fresh()->tamano);
    }
}
