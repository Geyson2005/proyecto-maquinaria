<?php

namespace Tests\Feature\Database\Migrations;

use App\Models\Equipo;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CompruebaRestriccionesBaseDatos;
use Tests\TestCase;

class EquipoArchivosTablaTest extends TestCase
{
    use CompruebaRestriccionesBaseDatos;
    use RefreshDatabase;

    private int $equipoId;

    private int $usuarioId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->equipoId = Equipo::factory()->create()->id;
        $this->usuarioId = $this->insertUserRow('adjunta@example.test');
    }

    private function insertarAdjunto(array $cambios = []): int
    {
        return DB::table('archivos_equipos')->insertGetId(array_merge([
            'equipo_id' => $this->equipoId,
            'clase' => 'foto',
            'ruta' => 'equipos/1/foto.jpg',
            'nombre_original' => 'foto.jpg',
            'mime' => 'image/jpeg',
            'tamano' => 2048,
            'subido_por' => $this->usuarioId,
            'created_at' => now(),
            'updated_at' => now(),
        ], $cambios));
    }

    public function test_ca067_tiene_las_columnas_esperadas(): void
    {
        $this->assertTrue(Schema::hasColumns('archivos_equipos', [
            'equipo_id', 'clase', 'ruta', 'nombre_original', 'mime', 'tamano', 'subido_por',
        ]));
    }

    public function test_ca067_acepta_fotografias_y_documentos_y_rechaza_otros_tipos(): void
    {
        $this->insertarAdjunto(['clase' => 'foto']);
        $this->insertarAdjunto(['clase' => 'documento']);

        $this->assertRejectedWithSqlState('23514', fn () => $this->insertarAdjunto(['clase' => 'video']));

        $this->assertSame(2, DB::table('archivos_equipos')->count());
    }

    public function test_ca067_un_equipo_con_adjuntos_no_puede_eliminarse(): void
    {
        $this->insertarAdjunto();

        $this->assertRejectedWithSqlState('23503', fn () => DB::table('equipos')->where('id', $this->equipoId)->delete());
    }

    public function test_ca067_un_usuario_que_adjunto_archivos_no_puede_eliminarse(): void
    {
        $this->insertarAdjunto();

        $this->assertRejectedWithSqlState('23503', fn () => DB::table('users')->where('id', $this->usuarioId)->delete());
    }

    public function test_ca067_existe_el_indice_por_equipo(): void
    {
        $this->assertIndexesExist(['archivos_equipos_equipos_idx']);
    }

    protected function assertRejectedWithSqlState(
        string $previstaSqlEstado,
        callable $operacion
    ): void {
        try {
            DB::transaction(
                function () use ($operacion): void {
                    $operacion();
                }
            );
        } catch (QueryException $e) {
            $this->assertSame(
                $previstaSqlEstado,
                (string) ($e->errorInfo[0] ?? $e->getCode()),
                'La base de datos rechazó la operación con un SQLSTATE diferente.'
            );

            return;
        }

        $this->fail(
            "Se esperaba que la base de datos rechazara la operación con SQLSTATE {$previstaSqlEstado}, pero la permitió."
        );
    }
}
