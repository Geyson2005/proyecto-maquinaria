<?php

namespace Tests\Unit\Models;

use App\Models\ArchivoEquipo;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

// Comprueba la asignación masiva de los datos del adjunto y el cast del tamaño.

#[CoversClass(ArchivoEquipo::class)]
class EquipoArchivoTest extends TestCase
{
    public function test_ca067_los_datos_del_adjunto_son_asignables_en_masa(): void
    {
        $archivo = new ArchivoEquipo([
            'equipo_id' => 7,
            'clase' => 'documento',
            'ruta' => 'equipos/7/manual.pdf',
            'nombre_original' => 'manual.pdf',
            'mime' => 'application/pdf',
            'tamano' => 2048,
            'subido_por' => 1,
        ]);

        $this->assertSame(7, $archivo->equipo_id);
        $this->assertSame('documento', $archivo->clase);
        $this->assertSame('manual.pdf', $archivo->nombre_original);
    }

    public function test_ca067_el_tamano_se_convierte_a_entero(): void
    {
        $archivo = (new ArchivoEquipo)->forceFill(['tamano' => '1024']);

        $this->assertSame(1024, $archivo->tamano);
    }
}
