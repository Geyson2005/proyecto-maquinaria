<?php

namespace Tests\Unit\Models;

use App\Enums\EstadoIncidencia;
use App\Enums\GravedadIncidencia;
use App\Enums\TipoIncidencia;
use App\Models\Incidencia;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(Incidencia::class)]
class IncidenciaTest extends TestCase
{
    public function test_ca154_el_equipo_el_tipo_la_severidad_y_la_descripcion_son_asignables_en_masa(): void
    {
        $incidencia = new Incidencia([
            'equipo_id' => 7,
            'tipo' => 'dano',
            'gravedad' => 'alta',
            'descripcion' => 'Fuga de aceite',
        ]);

        $this->assertSame(7, $incidencia->equipo_id);
        $this->assertSame(TipoIncidencia::Dano, $incidencia->tipo);
        $this->assertSame(GravedadIncidencia::Alta, $incidencia->gravedad);
        $this->assertSame('Fuga de aceite', $incidencia->descripcion);
    }

    public function test_ca159_los_campos_protegidos_no_son_asignables_en_masa(): void
    {
        $incidencia = new Incidencia([
            'descripcion' => 'Prueba',
            'estado' => 'resuelta',
            'codigo' => 'INC-000001',
            'origen' => 'devolucion',
            'alquiler_id' => 3,
            'detalle_devolucion_id' => 4,
            'notas_resolucion' => 'Resuelta a la fuerza',
            'resuelto_por' => 5,
            'reportado_por' => 6,
        ]);

        $this->assertSame('Prueba', $incidencia->descripcion);
        $this->assertNull($incidencia->estado);
        $this->assertNull($incidencia->codigo);
        $this->assertNull($incidencia->origen);
        $this->assertNull($incidencia->alquiler_id);
        $this->assertNull($incidencia->detalle_devolucion_id);
        $this->assertNull($incidencia->notas_resolucion);
        $this->assertNull($incidencia->resuelto_por);
        $this->assertNull($incidencia->reportado_por);
    }

    public function test_ca159_el_estado_y_la_fecha_de_resolucion_se_convierten(): void
    {
        $incidencia = (new Incidencia)->forceFill(['estado' => 'en_revision', 'resuelto_en' => '2026-12-05 10:00:00']);

        $this->assertSame(EstadoIncidencia::EnRevision, $incidencia->estado);
        $this->assertSame('2026-12-05', $incidencia->resuelto_en->toDateString());
    }
}
