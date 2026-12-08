<?php

namespace Tests\Unit\Models;

use App\Enums\EstadoAlquiler;
use App\Models\Alquiler;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(Alquiler::class)]
class AlquilerTest extends TestCase
{
    public function test_ca122_los_datos_del_alquiler_son_asignables_en_masa(): void
    {
        $alquiler = new Alquiler([
            'cliente_id' => 4,
            'fecha_inicio' => '2026-12-01',
            'fecha_devolucion_prevista' => '2026-12-05',
            'monto_total' => '1500.5',
        ]);

        $this->assertSame(4, $alquiler->cliente_id);
        $this->assertSame('2026-12-05', $alquiler->fecha_devolucion_prevista->toDateString());
        $this->assertSame('1500.50', $alquiler->monto_total);
    }

    public function test_ca129_los_campos_protegidos_no_son_asignables_en_masa(): void
    {
        $alquiler = new Alquiler([
            'cliente_id' => 4,
            'estado' => 'finalizado',
            'codigo' => 'ALQ-000001',
            'reserva_id' => 9,
            'solicitud_alquiler_id' => 8,
            'origen_monto' => 'calculado',
            'cancelado_por' => 5,
            'motivo_cancelacion' => 'Sin motivo',
            'creado_por' => 6,
        ]);

        $this->assertSame(4, $alquiler->cliente_id);
        $this->assertNull($alquiler->estado);
        $this->assertNull($alquiler->codigo);
        $this->assertNull($alquiler->reserva_id);
        $this->assertNull($alquiler->solicitud_alquiler_id);
        $this->assertNull($alquiler->origen_monto);
        $this->assertNull($alquiler->cancelado_por);
        $this->assertNull($alquiler->creado_por);
    }

    public function test_ca129_el_estado_se_convierte_a_enum(): void
    {
        $alquiler = (new Alquiler)->forceFill(['estado' => 'activo']);

        $this->assertSame(EstadoAlquiler::Activo, $alquiler->estado);
    }
}
