<?php

namespace Tests\Feature\Database\Migrations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\AssertsDatabaseConstraints;
use Tests\TestCase;


class EquipmentFilesTableTest extends TestCase
{
    use AssertsDatabaseConstraints;
    use RefreshDatabase;

    private int $equipoId;

    private int $usuarioId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->equipoId = \App\Models\Equipment::factory()->create()->id;
        $this->usuarioId = $this->insertUserRow('adjunta@example.test');
    }

    
    private function insertarAdjunto(array $cambios = []): int
    {
        return DB::table('equipment_files')->insertGetId(array_merge([
            'equipment_id' => $this->equipoId,
            'kind' => 'photo',
            'path' => 'equipment/1/foto.jpg',
            'original_name' => 'foto.jpg',
            'mime' => 'image/jpeg',
            'size' => 2048,
            'uploaded_by' => $this->usuarioId,
            'created_at' => now(),
            'updated_at' => now(),
        ], $cambios));
    }

    public function test_ca067_tiene_las_columnas_esperadas(): void
    {
        $this->assertTrue(Schema::hasColumns('equipment_files', [
            'equipment_id', 'kind', 'path', 'original_name', 'mime', 'size', 'uploaded_by',
        ]));
    }

    public function test_ca067_acepta_fotografias_y_documentos_y_rechaza_otros_tipos(): void
    {
        $this->insertarAdjunto(['kind' => 'photo']);
        $this->insertarAdjunto(['kind' => 'document']);

        $this->assertRejectedWithSqlState('23514', fn () => $this->insertarAdjunto(['kind' => 'video']));

        $this->assertSame(2, DB::table('equipment_files')->count());
    }

    public function test_ca067_un_equipo_con_adjuntos_no_puede_eliminarse(): void
    {
        $this->insertarAdjunto();

        $this->assertRejectedWithSqlState('23503', fn () => DB::table('equipment')->where('id', $this->equipoId)->delete());
    }

    public function test_ca067_un_usuario_que_adjunto_archivos_no_puede_eliminarse(): void
    {
        $this->insertarAdjunto();

        $this->assertRejectedWithSqlState('23503', fn () => DB::table('users')->where('id', $this->usuarioId)->delete());
    }

    public function test_ca067_existe_el_indice_por_equipo(): void
    {
        $this->assertIndexesExist(['equipment_files_equipment_idx']);
    }

    protected function assertRejectedWithSqlState(
        string $expectedSqlState,
        callable $operation
    ): void {
        try {
            \Illuminate\Support\Facades\DB::transaction(
                function () use ($operation): void {
                    $operation();
                }
            );
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertSame(
                $expectedSqlState,
                (string) ($e->errorInfo[0] ?? $e->getCode()),
                'La base de datos rechazó la operación con un SQLSTATE diferente.'
            );

            return;
        }

        $this->fail(
            "Se esperaba que la base de datos rechazara la operación con SQLSTATE {$expectedSqlState}, pero la permitió."
        );
    }
}