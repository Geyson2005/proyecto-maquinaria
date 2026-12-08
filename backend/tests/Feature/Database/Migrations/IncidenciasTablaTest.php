<?php

namespace Tests\Feature\Database\Migrations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CompruebaRestriccionesBaseDatos;
use Tests\Support\InteractuaConTablasAlquileres;
use Tests\TestCase;

class IncidenciasTablaTest extends TestCase
{
    use CompruebaRestriccionesBaseDatos;
    use InteractuaConTablasAlquileres;
    use RefreshDatabase;

    private int $usuarioId;

    private int $equipoId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuarioId = $this->insertUserRow();
        $this->equipoId = $this->insertEquipmentId();
    }

    private function fila(array $cambios = []): array
    {
        return array_merge([
            'codigo' => 'INC-'.strtoupper(substr(uniqid(), -8)),
            'equipo_id' => $this->equipoId,
            'tipo' => 'dano',
            'gravedad' => 'media',
            'descripcion' => 'Fuga de aceite en el brazo hidráulico',
            'estado' => 'abierta',
            'origen' => 'manual',
            'reportado_por' => $this->usuarioId,
            'created_at' => now(),
            'updated_at' => now(),
        ], $cambios);
    }

    private function insertar(array $cambios = []): int
    {
        return DB::table('incidencias')->insertGetId($this->fila($cambios));
    }

    private function itemDevuelto(): int
    {
        $clienteId = $this->insertCustomerId($this->usuarioId, (string) random_int(10000000, 99999999));
        $alquilerId = $this->insertRentalId($this->usuarioId, $clienteId);
        $detalleId = $this->insertRentalItemId($alquilerId, $this->equipoId);
        $devolucionId = $this->insertRentalReturnId($alquilerId, $this->usuarioId);

        return $this->insertReturnItemId($devolucionId, $detalleId, ['resultado' => 'danado', 'descripcion_dano' => 'Daño en la cuchara']);
    }

    public function test_tiene_las_columnas_esperadas(): void
    {
        $this->assertTrue(Schema::hasColumns('incidencias', [
            'codigo', 'equipo_id', 'alquiler_id', 'detalle_devolucion_id', 'tipo', 'gravedad', 'descripcion', 'estado',
            'origen', 'reportado_por', 'revisado_por', 'revisado_en', 'notas_resolucion', 'resuelto_por', 'resuelto_en',
        ]));
    }

    public function test_ca153_el_codigo_es_unico(): void
    {
        $this->insertar(['codigo' => 'INC-000001']);

        $this->assertRejectedWithSqlState('23505', fn () => $this->insertar(['codigo' => 'INC-000001']));
    }

    public function test_ca154_por_defecto_la_incidencia_nace_abierta_y_manual(): void
    {
        $fila = $this->fila();
        unset($fila['estado'], $fila['origen']);

        $id = DB::table('incidencias')->insertGetId($fila);

        $this->assertSame('abierta', DB::table('incidencias')->where('id', $id)->value('estado'));
        $this->assertSame('manual', DB::table('incidencias')->where('id', $id)->value('origen'));
    }

    public function test_un_tipo_severidad_estado_u_origen_desconocido_se_rechaza(): void
    {
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['tipo' => 'robo']));
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['gravedad' => 'grave']));
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['estado' => 'cerrada']));
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['origen' => 'asistente']));
    }

    public function test_ca155_el_tipo_y_la_descripcion_son_obligatorios(): void
    {
        $this->assertRejectedWithSqlState('23502', fn () => $this->insertar(['tipo' => null]));
        $this->assertRejectedWithSqlState('23502', fn () => $this->insertar(['descripcion' => null]));
        $this->assertRejectedWithSqlState('23502', fn () => $this->insertar(['gravedad' => null]));
    }

    public function test_ca159_una_incidencia_en_revision_exige_quien_y_cuando(): void
    {
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['estado' => 'en_revision']));

        $id = $this->insertar(['estado' => 'en_revision', 'revisado_por' => $this->usuarioId, 'revisado_en' => now()]);

        $this->assertDatabaseHas('incidencias', ['id' => $id, 'estado' => 'en_revision']);
    }

    public function test_ca159_una_incidencia_resuelta_exige_notas_usuario_y_fecha(): void
    {
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['estado' => 'resuelta']));
        $this->assertRejectedWithSqlState(
            '23514',
            fn () => $this->insertar(['estado' => 'resuelta', 'resuelto_por' => $this->usuarioId, 'resuelto_en' => now()]),
        );

        $id = $this->insertar([
            'estado' => 'resuelta', 'notas_resolucion' => 'Reparación completada',
            'resuelto_por' => $this->usuarioId, 'resuelto_en' => now(),
        ]);

        $this->assertDatabaseHas('incidencias', ['id' => $id, 'estado' => 'resuelta']);
    }

    public function test_ca153_una_incidencia_de_devolucion_exige_el_equipo_devuelto(): void
    {
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['origen' => 'devolucion']));

        $id = $this->insertar(['origen' => 'devolucion', 'detalle_devolucion_id' => $this->itemDevuelto()]);

        $this->assertDatabaseHas('incidencias', ['id' => $id, 'origen' => 'devolucion']);
    }

    public function test_ca153_cada_equipo_devuelto_genera_a_lo_sumo_una_incidencia(): void
    {
        $devolucionDetalleId = $this->itemDevuelto();
        $this->insertar(['origen' => 'devolucion', 'detalle_devolucion_id' => $devolucionDetalleId]);

        $this->assertRejectedWithSqlState('23505', fn () => $this->insertar(['origen' => 'devolucion', 'detalle_devolucion_id' => $devolucionDetalleId]));
    }

    public function test_ca154_las_incidencias_manuales_sin_devolucion_pueden_ser_varias(): void
    {
        $this->insertar();
        $this->insertar();

        $this->assertSame(2, DB::table('incidencias')->whereNull('detalle_devolucion_id')->count());
    }

    public function test_un_equipo_o_un_usuario_con_incidencias_no_pueden_eliminarse(): void
    {
        $this->insertar();

        $this->assertRejectedWithSqlState('23503', fn () => DB::table('equipos')->where('id', $this->equipoId)->delete());
        $this->assertRejectedWithSqlState('23503', fn () => DB::table('users')->where('id', $this->usuarioId)->delete());
    }

    public function test_ca153_la_secuencia_de_codigos_avanza_de_uno_en_uno(): void
    {
        $primero = (int) DB::selectOne("SELECT nextval('secuencia_codigos_incidencias') AS value")->value;
        $segundo = (int) DB::selectOne("SELECT nextval('secuencia_codigos_incidencias') AS value")->value;

        $this->assertSame($primero + 1, $segundo);
    }

    public function test_ca156_los_indices_esperados_existen(): void
    {
        $this->assertIndexesExist([
            'incidencias_code_unique',
            'incidencias_equipos_idx',
            'incidencias_rental_idx',
            'incidencias_status_idx',
            'incidencias_blocking_idx',
            'incidencias_return_item_unique',
        ]);
    }
}
