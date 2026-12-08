<?php

namespace Tests\Feature\Database\Migrations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CompruebaRestriccionesBaseDatos;
use Tests\Support\InteractuaConTablasAlquileres;
use Tests\TestCase;

class AlquilerDetallesTablaTest extends TestCase
{
    use CompruebaRestriccionesBaseDatos;
    use InteractuaConTablasAlquileres;
    use RefreshDatabase;

    private int $usuarioId;

    private int $alquilerId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuarioId = $this->insertUserRow();
        $this->alquilerId = $this->insertRentalId($this->usuarioId, $this->insertCustomerId($this->usuarioId));
    }

    private function insertar(array $cambios = [], ?int $alquilerId = null, ?int $equipoId = null): int
    {
        return $this->insertRentalItemId($alquilerId ?? $this->alquilerId, $equipoId ?? $this->insertEquipmentId(), $cambios);
    }

    public function test_tiene_las_columnas_esperadas(): void
    {
        $this->assertTrue(Schema::hasColumns('detalles_alquileres', ['alquiler_id', 'equipo_id', 'estado', 'fecha_entrega', 'fecha_devolucion']));
    }

    public function test_ca121_por_defecto_el_equipo_nace_pendiente_de_entrega(): void
    {
        $fila = $this->rentalItemRow($this->alquilerId, $this->insertEquipmentId());
        unset($fila['estado']);

        $id = DB::table('detalles_alquileres')->insertGetId($fila);

        $this->assertSame('pendiente_entrega', DB::table('detalles_alquileres')->where('id', $id)->value('estado'));
    }

    public function test_un_estado_desconocido_se_rechaza(): void
    {
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['estado' => 'perdido']));
    }

    public function test_ca131_un_equipo_pendiente_de_entrega_no_puede_traer_fechas(): void
    {
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['fecha_entrega' => '2026-12-01']));
    }

    public function test_ca128_un_equipo_entregado_exige_la_fecha_de_entrega(): void
    {
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['estado' => 'entregado']));

        $id = $this->insertar(['estado' => 'entregado', 'fecha_entrega' => '2026-12-01']);

        $this->assertDatabaseHas('detalles_alquileres', ['id' => $id, 'estado' => 'entregado']);
    }

    public function test_ca145_un_equipo_devuelto_exige_las_fechas_de_entrega_y_devolucion(): void
    {
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['estado' => 'devuelto', 'fecha_entrega' => '2026-12-01']));

        $id = $this->insertar(['estado' => 'devuelto', 'fecha_entrega' => '2026-12-01', 'fecha_devolucion' => '2026-12-05']);

        $this->assertDatabaseHas('detalles_alquileres', ['id' => $id, 'estado' => 'devuelto']);
    }

    public function test_ca148_la_devolucion_no_puede_ser_anterior_a_la_entrega(): void
    {
        $this->assertRejectedWithSqlState(
            '23514',
            fn () => $this->insertar(['estado' => 'devuelto', 'fecha_entrega' => '2026-12-05', 'fecha_devolucion' => '2026-12-01']),
        );

        $id = $this->insertar(['estado' => 'devuelto', 'fecha_entrega' => '2026-12-05', 'fecha_devolucion' => '2026-12-05']);

        $this->assertDatabaseHas('detalles_alquileres', ['id' => $id]);
    }

    public function test_ca121_no_se_repite_el_mismo_equipo_en_un_alquiler_pero_si_en_otro(): void
    {
        $equipoId = $this->insertEquipmentId();
        $this->insertar([], null, $equipoId);

        $this->assertRejectedWithSqlState('23505', fn () => $this->insertar([], null, $equipoId));

        $otroAlquiler = $this->insertRentalId($this->usuarioId, $this->insertCustomerId($this->usuarioId, '87654321'));
        $this->insertar([], $otroAlquiler, $equipoId);

        $this->assertSame(2, DB::table('detalles_alquileres')->where('equipo_id', $equipoId)->count());
    }

    public function test_un_alquiler_o_un_equipo_con_items_no_pueden_eliminarse(): void
    {
        $equipoId = $this->insertEquipmentId();
        $this->insertar([], null, $equipoId);

        $this->assertRejectedWithSqlState('23503', fn () => DB::table('alquileres')->where('id', $this->alquilerId)->delete());
        $this->assertRejectedWithSqlState('23503', fn () => DB::table('equipos')->where('id', $equipoId)->delete());
    }

    public function test_los_indices_esperados_existen(): void
    {
        $this->assertIndexesExist(['detalles_alquileres_unique', 'detalles_alquileres_equipos_idx', 'detalles_alquileres_status_idx']);
    }
}
