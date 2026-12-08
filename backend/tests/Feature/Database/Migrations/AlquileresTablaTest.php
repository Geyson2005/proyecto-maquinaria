<?php

namespace Tests\Feature\Database\Migrations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CompruebaRestriccionesBaseDatos;
use Tests\Support\InteractuaConTablasAlquileres;
use Tests\TestCase;

class AlquileresTablaTest extends TestCase
{
    use CompruebaRestriccionesBaseDatos;
    use InteractuaConTablasAlquileres;
    use RefreshDatabase;

    private int $usuarioId;

    private int $clienteId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuarioId = $this->insertUserRow();
        $this->clienteId = $this->insertCustomerId($this->usuarioId);
    }

    private function insertar(array $cambios = []): int
    {
        return $this->insertRentalId($this->usuarioId, $this->clienteId, $cambios);
    }

    private function datosDeCancelacion(): array
    {
        return [
            'estado' => 'cancelado',
            'cancelado_en' => now(),
            'cancelado_por' => $this->usuarioId,
            'motivo_cancelacion' => 'El cliente desistió',
        ];
    }

    public function test_tiene_las_columnas_esperadas(): void
    {
        $this->assertTrue(Schema::hasColumns('alquileres', [
            'codigo', 'reserva_id', 'solicitud_alquiler_id', 'cliente_id', 'fecha_inicio', 'fecha_devolucion_prevista',
            'estado', 'monto_total', 'origen_monto', 'completado_en', 'cancelado_en', 'cancelado_por',
            'motivo_cancelacion', 'atraso_notificado_en', 'creado_por', 'actualizado_por',
        ]));
    }

    public function test_ca121_el_codigo_es_unico(): void
    {
        $this->insertar(['codigo' => 'ALQ-000001']);

        $this->assertRejectedWithSqlState('23505', fn () => $this->insertar(['codigo' => 'ALQ-000001']));
    }

    public function test_ca121_por_defecto_nace_pendiente_de_entrega_con_monto_cero_y_origen_manual(): void
    {
        $fila = $this->rentalRow($this->usuarioId, $this->clienteId);
        unset($fila['estado'], $fila['monto_total'], $fila['origen_monto']);

        $id = DB::table('alquileres')->insertGetId($fila);
        $guardado = DB::table('alquileres')->where('id', $id)->first();

        $this->assertSame('pendiente_entrega', $guardado->estado);
        $this->assertSame('0.00', $guardado->monto_total);
        $this->assertSame('manual', $guardado->origen_monto);
    }

    public function test_un_estado_o_un_origen_de_monto_desconocido_se_rechaza(): void
    {
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['estado' => 'entregado']));
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['origen_monto' => 'estimado']));
    }

    public function test_ca123_la_fecha_prevista_no_puede_ser_anterior_al_inicio(): void
    {
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['fecha_inicio' => '2026-12-05', 'fecha_devolucion_prevista' => '2026-12-01']));

        $id = $this->insertar(['fecha_inicio' => '2026-12-05', 'fecha_devolucion_prevista' => '2026-12-05']);

        $this->assertDatabaseHas('alquileres', ['id' => $id]);
    }

    public function test_ca124_el_monto_no_puede_ser_negativo_pero_cero_y_decimales_si_se_aceptan(): void
    {
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['monto_total' => -1]));

        $this->insertar(['monto_total' => 0]);
        $id = $this->insertar(['monto_total' => 1500.5]);

        $this->assertSame('1500.50', DB::table('alquileres')->where('id', $id)->value('monto_total'));
    }

    public function test_ca130_un_alquiler_cancelado_exige_fecha_usuario_y_motivo(): void
    {
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['estado' => 'cancelado']));
        $this->assertRejectedWithSqlState(
            '23514',
            fn () => $this->insertar(['estado' => 'cancelado', 'cancelado_en' => now(), 'cancelado_por' => $this->usuarioId]),
        );

        $id = $this->insertar($this->datosDeCancelacion());

        $this->assertDatabaseHas('alquileres', ['id' => $id, 'estado' => 'cancelado']);
    }

    public function test_ca152_un_alquiler_finalizado_exige_la_fecha_de_cierre(): void
    {
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['estado' => 'finalizado']));

        $id = $this->insertar(['estado' => 'finalizado', 'completado_en' => now()]);

        $this->assertDatabaseHas('alquileres', ['id' => $id, 'estado' => 'finalizado']);
    }

    public function test_ca121_una_reserva_solo_puede_tener_un_alquiler_vigente(): void
    {
        $reservaId = $this->insertReservationId($this->usuarioId, $this->clienteId);
        $this->insertar(['reserva_id' => $reservaId]);

        $this->assertRejectedWithSqlState('23505', fn () => $this->insertar(['reserva_id' => $reservaId]));
    }

    public function test_ca130_un_alquiler_cancelado_no_cuenta_y_permite_crear_otro_para_la_misma_reserva(): void
    {
        $reservaId = $this->insertReservationId($this->usuarioId, $this->clienteId);

        $this->insertar(array_merge(['reserva_id' => $reservaId], $this->datosDeCancelacion()));
        $this->insertar(['reserva_id' => $reservaId]);

        $this->assertSame(2, DB::table('alquileres')->where('reserva_id', $reservaId)->count());
    }

    public function test_ca122_los_alquileres_directos_sin_reserva_pueden_ser_varios(): void
    {
        $this->insertar();
        $this->insertar();

        $this->assertSame(2, DB::table('alquileres')->whereNull('reserva_id')->count());
    }

    public function test_un_cliente_o_una_reserva_con_alquileres_no_pueden_eliminarse(): void
    {
        $reservaId = $this->insertReservationId($this->usuarioId, $this->clienteId);
        $this->insertar(['reserva_id' => $reservaId]);

        $this->assertRejectedWithSqlState('23503', fn () => DB::table('reservas')->where('id', $reservaId)->delete());
        $this->assertRejectedWithSqlState('23503', fn () => DB::table('clientes')->where('id', $this->clienteId)->delete());
    }

    public function test_el_cliente_y_el_creador_son_obligatorios(): void
    {
        $sinCliente = $this->rentalRow($this->usuarioId, $this->clienteId);
        unset($sinCliente['cliente_id']);

        $sinCreador = $this->rentalRow($this->usuarioId, $this->clienteId);
        unset($sinCreador['creado_por']);

        $this->assertRejectedWithSqlState('23502', fn () => DB::table('alquileres')->insert($sinCliente));
        $this->assertRejectedWithSqlState('23502', fn () => DB::table('alquileres')->insert($sinCreador));
    }

    public function test_ca121_la_secuencia_de_codigos_avanza_de_uno_en_uno(): void
    {
        $primero = (int) DB::selectOne("SELECT nextval('secuencia_codigos_alquileres') AS value")->value;
        $segundo = (int) DB::selectOne("SELECT nextval('secuencia_codigos_alquileres') AS value")->value;

        $this->assertSame($primero + 1, $segundo);
    }

    public function test_los_indices_esperados_existen(): void
    {
        $this->assertIndexesExist([
            'alquileres_code_unique',
            'alquileres_status_idx',
            'alquileres_customer_idx',
            'alquileres_return_date_idx',
            'alquileres_period_idx',
            'alquileres_reservation_live_unique',
        ]);
    }
}
