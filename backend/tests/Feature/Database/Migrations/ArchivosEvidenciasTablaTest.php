<?php

namespace Tests\Feature\Database\Migrations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CompruebaRestriccionesBaseDatos;
use Tests\TestCase;

class ArchivosEvidenciasTablaTest extends TestCase
{
    use CompruebaRestriccionesBaseDatos;
    use RefreshDatabase;

    private int $usuarioId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuarioId = $this->insertUserRow();
    }

    private function insertar(array $cambios = []): int
    {
        return DB::table('archivos_evidencias')->insertGetId(array_merge([
            'tipo_entidad' => 'entrega',
            'entidad_id' => 1,
            'clase' => 'foto',
            'ruta' => 'evidence/entrega/1/foto.jpg',
            'nombre_original' => 'foto.jpg',
            'mime' => 'image/jpeg',
            'tamano' => 2048,
            'subido_por' => $this->usuarioId,
            'created_at' => now(),
            'updated_at' => now(),
        ], $cambios));
    }

    public function test_tiene_las_columnas_esperadas(): void
    {
        $this->assertTrue(Schema::hasColumns('archivos_evidencias', [
            'tipo_entidad', 'entidad_id', 'clase', 'ruta', 'nombre_original', 'mime', 'tamano', 'subido_por',
        ]));
    }

    public function test_ca135_ca162_acepta_fotografias_de_entregas_y_de_incidencias(): void
    {
        $this->insertar(['tipo_entidad' => 'entrega']);
        $this->insertar(['tipo_entidad' => 'incidencia']);

        $this->assertSame(2, DB::table('archivos_evidencias')->count());
    }

    public function test_ca136_ca163_rechaza_destinos_y_tipos_desconocidos(): void
    {
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['tipo_entidad' => 'alquiler']));
        $this->assertRejectedWithSqlState('23514', fn () => $this->insertar(['clase' => 'video']));
    }

    public function test_un_usuario_que_cargo_evidencias_no_puede_eliminarse(): void
    {
        $this->insertar();

        $this->assertRejectedWithSqlState('23503', fn () => DB::table('users')->where('id', $this->usuarioId)->delete());
    }

    public function test_existe_el_indice_por_destino(): void
    {
        $this->assertIndexesExist(['archivos_evidencias_entity_idx']);
    }
}
