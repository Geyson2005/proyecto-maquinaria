<?php

namespace Tests\Feature\Database\Migrations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CompruebaRestriccionesBaseDatos;
use Tests\Support\InteractuaConTablasAlquileres;
use Tests\TestCase;

class TablasEntregasTest extends TestCase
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

    private function nuevoItem(): int
    {
        return $this->insertRentalItemId($this->alquilerId, $this->insertEquipmentId());
    }

    public function test_tiene_las_columnas_esperadas(): void
    {
        $this->assertTrue(Schema::hasColumns('entregas', ['alquiler_id', 'fecha_entrega', 'entregado_por', 'nombre_receptor', 'notas']));
        $this->assertTrue(Schema::hasColumns('detalles_entregas', ['entrega_id', 'detalle_alquiler_id', 'condicion', 'accesorios', 'observaciones']));
    }

    public function test_ca131_toda_entrega_tiene_responsable_y_fecha(): void
    {
        $sinResponsable = ['alquiler_id' => $this->alquilerId, 'fecha_entrega' => '2026-12-01', 'created_at' => now(), 'updated_at' => now()];
        $sinFecha = ['alquiler_id' => $this->alquilerId, 'entregado_por' => $this->usuarioId, 'created_at' => now(), 'updated_at' => now()];

        $this->assertRejectedWithSqlState('23502', fn () => DB::table('entregas')->insert($sinResponsable));
        $this->assertRejectedWithSqlState('23502', fn () => DB::table('entregas')->insert($sinFecha));
    }

    public function test_ca131_una_entrega_guarda_condicion_accesorios_y_observaciones_por_equipo(): void
    {
        $entregaId = $this->insertDeliveryId($this->alquilerId, $this->usuarioId, ['nombre_receptor' => 'Juan Pérez']);

        $uno = $this->insertDeliveryItemId($entregaId, $this->nuevoItem(), ['condicion' => 'bueno', 'accesorios' => 'Cuchara estándar']);
        $otro = $this->insertDeliveryItemId($entregaId, $this->nuevoItem(), ['condicion' => 'regular', 'observaciones' => 'Rayones en la cabina']);

        $this->assertSame(2, DB::table('detalles_entregas')->where('entrega_id', $entregaId)->count());
        $this->assertSame('Cuchara estándar', DB::table('detalles_entregas')->where('id', $uno)->value('accesorios'));
        $this->assertSame('Rayones en la cabina', DB::table('detalles_entregas')->where('id', $otro)->value('observaciones'));
    }

    public function test_ca131_una_condicion_desconocida_se_rechaza(): void
    {
        $entregaId = $this->insertDeliveryId($this->alquilerId, $this->usuarioId);

        $this->assertRejectedWithSqlState('23514', fn () => $this->insertDeliveryItemId($entregaId, $this->nuevoItem(), ['condicion' => 'excelente']));
    }

    public function test_ca133_un_alquiler_admite_varias_entregas_parciales(): void
    {
        $primera = $this->insertDeliveryId($this->alquilerId, $this->usuarioId);
        $segunda = $this->insertDeliveryId($this->alquilerId, $this->usuarioId, ['fecha_entrega' => '2026-12-02']);

        $this->insertDeliveryItemId($primera, $this->nuevoItem());
        $this->insertDeliveryItemId($segunda, $this->nuevoItem());

        $this->assertSame(2, DB::table('entregas')->where('alquiler_id', $this->alquilerId)->count());
    }

    public function test_ca134_un_equipo_del_alquiler_no_puede_entregarse_dos_veces(): void
    {
        $detalleId = $this->nuevoItem();
        $primera = $this->insertDeliveryId($this->alquilerId, $this->usuarioId);
        $segunda = $this->insertDeliveryId($this->alquilerId, $this->usuarioId);

        $this->insertDeliveryItemId($primera, $detalleId);

        $this->assertRejectedWithSqlState('23505', fn () => $this->insertDeliveryItemId($segunda, $detalleId));
    }

    public function test_un_alquiler_una_entrega_o_un_equipo_entregado_no_pueden_eliminarse(): void
    {
        $detalleId = $this->nuevoItem();
        $entregaId = $this->insertDeliveryId($this->alquilerId, $this->usuarioId);
        $this->insertDeliveryItemId($entregaId, $detalleId);

        $this->assertRejectedWithSqlState('23503', fn () => DB::table('entregas')->where('id', $entregaId)->delete());
        $this->assertRejectedWithSqlState('23503', fn () => DB::table('detalles_alquileres')->where('id', $detalleId)->delete());
        $this->assertRejectedWithSqlState('23503', fn () => DB::table('alquileres')->where('id', $this->alquilerId)->delete());
    }

    public function test_los_indices_esperados_existen(): void
    {
        $this->assertIndexesExist(['entregas_rental_idx', 'detalles_entregas_rental_item_unique', 'detalles_entregas_delivery_idx']);
    }
}
