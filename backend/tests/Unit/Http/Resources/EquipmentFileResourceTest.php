<?php

namespace Tests\Unit\Http\Resources;

use App\Http\Resources\EquipmentFileResource;
use App\Models\EquipmentFile;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * Clase bajo prueba: App\Http\Resources\EquipmentFileResource
 *
 * Comprueba los campos del adjunto y su enlace de descarga autenticado.
 */
#[CoversClass(EquipmentFileResource::class)]
class EquipmentFileResourceTest extends TestCase
{
    private function adjunto(): EquipmentFile
    {
        return (new EquipmentFile)->forceFill([
            'id' => 5,
            'equipment_id' => 7,
            'kind' => 'photo',
            'original_name' => 'foto.jpg',
            'mime' => 'image/jpeg',
            'size' => 2048,
            'uploaded_by' => 1,
        ]);
    }

    public function test_ca067_expone_los_datos_del_adjunto(): void
    {
        $datos = (new EquipmentFileResource($this->adjunto()))->resolve();

        $this->assertSame(5, $datos['id']);
        $this->assertSame('photo', $datos['kind']);
        $this->assertSame('foto.jpg', $datos['original_name']);
        $this->assertSame(2048, $datos['size']);
    }

    public function test_ca067_el_enlace_de_descarga_apunta_a_la_ruta_autenticada_del_equipo(): void
    {
        $datos = (new EquipmentFileResource($this->adjunto()))->resolve();

        $this->assertStringEndsWith('/api/v1/equipment/7/files/5', $datos['download_url']);
    }
}