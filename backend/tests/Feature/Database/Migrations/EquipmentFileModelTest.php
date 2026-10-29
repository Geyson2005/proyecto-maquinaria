<?php

namespace Tests\Feature\Database;

use App\Models\Equipment;
use App\Models\EquipmentFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;


class EquipmentFileModelTest extends TestCase
{
    use RefreshDatabase;

    private function adjunto(Equipment $equipo, User $usuario): EquipmentFile
    {
        return EquipmentFile::create([
            'equipment_id' => $equipo->id,
            'kind' => 'document',
            'path' => "equipment/{$equipo->id}/manual.pdf",
            'original_name' => 'manual.pdf',
            'mime' => 'application/pdf',
            'size' => 4096,
            'uploaded_by' => $usuario->id,
        ]);
    }

    public function test_ca067_pertenece_a_su_equipo_y_al_usuario_que_lo_adjunto(): void
    {
        $equipo = Equipment::factory()->create();
        $usuario = User::factory()->admin()->create();

        $adjunto = $this->adjunto($equipo, $usuario);

        $this->assertTrue($adjunto->equipment->is($equipo));
        $this->assertTrue($adjunto->uploader->is($usuario));
    }

    public function test_ca067_un_equipo_tiene_muchos_adjuntos(): void
    {
        $equipo = Equipment::factory()->create();
        $usuario = User::factory()->admin()->create();

        $this->adjunto($equipo, $usuario);
        $this->adjunto($equipo, $usuario);
        $this->adjunto(Equipment::factory()->create(), $usuario);

        $this->assertCount(2, $equipo->files);
    }

    public function test_ca067_el_tamano_se_guarda_y_se_lee_como_entero(): void
    {
        $adjunto = $this->adjunto(Equipment::factory()->create(), User::factory()->admin()->create());

        $this->assertSame(4096, $adjunto->fresh()->size);
    }
}