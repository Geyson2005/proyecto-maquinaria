<?php

namespace Tests\Unit\Models;

use App\Models\EquipmentFile;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;


 // Comprueba la asignación masiva de los datos del adjunto y el cast del tamaño.

#[CoversClass(EquipmentFile::class)]
class EquipmentFileTest extends TestCase
{
    public function test_ca067_los_datos_del_adjunto_son_asignables_en_masa(): void
    {
        $archivo = new EquipmentFile([
            'equipment_id' => 7,
            'kind' => 'document',
            'path' => 'equipment/7/manual.pdf',
            'original_name' => 'manual.pdf',
            'mime' => 'application/pdf',
            'size' => 2048,
            'uploaded_by' => 1,
        ]);

        $this->assertSame(7, $archivo->equipment_id);
        $this->assertSame('document', $archivo->kind);
        $this->assertSame('manual.pdf', $archivo->original_name);
    }

    public function test_ca067_el_tamano_se_convierte_a_entero(): void
    {
        $archivo = (new EquipmentFile)->forceFill(['size' => '1024']);

        $this->assertSame(1024, $archivo->size);
    }
}