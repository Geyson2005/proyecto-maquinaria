<?php

namespace Tests\Feature\Database\Migrations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CompruebaRestriccionesBaseDatos;
use Tests\Support\InteractuaConTablasAlquileres;
use Tests\TestCase;

class TablasDevolucionesAlquilerTest extends TestCase
{
    use CompruebaRestriccionesBaseDatos;
    use InteractuaConTablasAlquileres;
    use RefreshDatabase;

    private int $usuarioId;

    private int $alquilerId;

    private int $devolucionId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuarioId = $this->insertUserRow();
        $this->alquilerId = $this->insertRentalId($this->usuarioId, $this->insertCustomerId($this->usuarioId));
        $this->devolucionId = $this->insertRentalReturnId($this->alquilerId, $this->usuarioId);
    }

    private function nuevoItem(): int
    {
        return $this->insertRentalItemId($this->alquilerId, $this->insertEquipmentId());
    }

    private function insertar(array $cambios = [], ?int $detalleId = null): int
    {
        return $this->insertReturnItemId($this->devolucionId, $detalleId ?? $this->nuevoItem(), $cambios);
    }

    public function test_tiene_las_columnas_esperadas(): void
    {
        $this->assertTrue(Schema::hasColumns('devoluciones_alquiler', ['alquiler_id', 'fecha_devolucion', 'registrado_por', 'notas']));
        $this->assertTrue(Schema::hasColumns('detalles_devoluciones', [
            'devolucion_alquiler_id', 'detalle_alquiler_id', 'condicion', 'resultado', 'accesorios',
            'elementos_faltantes', 'descripcion_dano', 'observaciones',
        ]));
    }

    public function test_ca145_toda_devolucion_tiene_fecha_real_y_quien_la_registra(): void
    {
        $sinUsuario = ['alquiler_id' => $this->alquilerId, 'fecha_devolucion' => '2026-12-05', 'created_at' => now(), 'updated_at' => now()];
        $sinFecha = ['alquiler_id' => $this->alquilerId, 'registrado_por' => $this->usuarioId, 'created_at' => now(), 'updated_at' => now()];

        $this->assertRejectedWithSqlState('23502', fn () => DB::table('devoluciones_alquiler')->insert($sinUsuario));
        $this->assertRejectedWithSqlState('23502', fn () => DB::table('devoluciones_alquiler')->insert($sinFecha));
    }

    public function test_ca145_un_resultado_o_una_condicion_desconocida_se_rechaza(): void
    {
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['resultado' => 'perdido']));
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['condicion' => 'excelente']));
    }

    public function test_ca149_un_equipo_en_buen_estado_se_registra_sin_daños(): void
    {
        $id = $this->insertar(['resultado' => 'bueno', 'accesorios' => 'Cuchara estándar']);

        $this->assertDatabaseHas('detalles_devoluciones', ['id' => $id, 'resultado' => 'bueno']);
    }

    public function test_ca149_un_equipo_en_buen_estado_no_puede_traer_daños_ni_faltantes(): void
    {
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['resultado' => 'bueno', 'descripcion_dano' => 'Daño']));
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['resultado' => 'bueno', 'elementos_faltantes' => 'Falta una llave']));
    }

    public function test_ca146_un_equipo_danado_exige_la_descripcion_del_daño_o_del_faltante(): void
    {
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['resultado' => 'danado']));

        $this->insertar(['resultado' => 'danado', 'descripcion_dano' => 'Daño en la cuchara']);
        $this->insertar(['resultado' => 'danado', 'elementos_faltantes' => 'Falta la llave de ruedas']);

        $this->assertSame(2, DB::table('detalles_devoluciones')->where('resultado', 'danado')->count());
    }

    public function test_ca150_un_equipo_que_requiere_mantenimiento_no_exige_describir_daños(): void
    {
        $id = $this->insertar(['resultado' => 'requiere_mantenimiento', 'observaciones' => 'Requiere cambio de aceite']);

        $this->assertDatabaseHas('detalles_devoluciones', ['id' => $id, 'resultado' => 'requiere_mantenimiento']);
    }

    public function test_ca147_un_equipo_del_alquiler_no_puede_devolverse_dos_veces(): void
    {
        $detalleId = $this->nuevoItem();
        $this->insertar([], $detalleId);

        $this->assertRejectedWithSqlState('23505', fn () => $this->insertar([], $detalleId));
    }

    public function test_un_alquiler_una_devolucion_o_un_equipo_devuelto_no_pueden_eliminarse(): void
    {
        $detalleId = $this->nuevoItem();
        $this->insertar([], $detalleId);

        $this->assertRejectedWithSqlState('23503', fn () => DB::table('devoluciones_alquiler')->where('id', $this->devolucionId)->delete());
        $this->assertRejectedWithSqlState('23503', fn () => DB::table('detalles_alquileres')->where('id', $detalleId)->delete());
        $this->assertRejectedWithSqlState('23503', fn () => DB::table('alquileres')->where('id', $this->alquilerId)->delete());
    }

    public function test_los_indices_esperados_existen(): void
    {
        $this->assertIndexesExist(['devoluciones_alquiler_rental_idx', 'detalles_devoluciones_rental_item_unique', 'detalles_devoluciones_return_idx']);
    }
}
