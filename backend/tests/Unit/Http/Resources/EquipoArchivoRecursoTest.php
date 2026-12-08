<?php

namespace Tests\Unit\Http\Resources;

use App\Http\Resources\ArchivoEquipoRecurso;
use App\Models\ArchivoEquipo;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ArchivoEquipoRecurso::class)]
class EquipoArchivoRecursoTest extends TestCase
{
    private function adjunto(): ArchivoEquipo
    {
        return (new ArchivoEquipo)->forceFill([
            'id' => 5,
            'equipo_id' => 7,
            'clase' => 'foto',
            'nombre_original' => 'foto.jpg',
            'mime' => 'image/jpeg',
            'tamano' => 2048,
            'subido_por' => 1,
        ]);
    }

    public function test_ca067_expone_los_datos_del_adjunto(): void
    {
        $datos = (new ArchivoEquipoRecurso($this->adjunto()))->resolve();

        $this->assertSame(5, $datos['id']);
        $this->assertSame('foto', $datos['clase']);
        $this->assertSame('foto.jpg', $datos['nombre_original']);
        $this->assertSame(2048, $datos['tamano']);
    }

    public function test_ca067_el_enlace_de_descarga_apunta_a_la_ruta_autenticada_del_equipo(): void
    {
        $datos = (new ArchivoEquipoRecurso($this->adjunto()))->resolve();

        $this->assertStringEndsWith('/api/v1/equipos/7/archivos/5', $datos['url_descarga']);
    }
}
