<?php

namespace Tests\Feature\Database\Migrations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CompruebaRestriccionesBaseDatos;
use Tests\TestCase;

class AuditoriaRegistrosTablaTest extends TestCase
{
    use CompruebaRestriccionesBaseDatos;
    use RefreshDatabase;

    private function insertLog(?int $usuarioId = null): int
    {
        return DB::table('registros_auditoria')->insertGetId([
            'usuario_id' => $usuarioId,
            'accion' => 'test.created',
            'tipo_entidad' => 'test',
            'entidad_id' => 1,
            'valores_nuevos' => json_encode(['campo' => 'valor']),
            'created_at' => now(),
        ]);
    }

    public function test_ca036_trigger_bloquea_la_actualizacion_de_auditoria(): void
    {
        $id = $this->insertLog();

        $this->assertRejectedByDatabase(fn () => DB::table('registros_auditoria')->where('id', $id)->update(['accion' => 'otra']));

        $this->assertSame('test.created', DB::table('registros_auditoria')->where('id', $id)->value('accion'));
    }

    public function test_ca036_trigger_bloquea_la_eliminacion_de_auditoria(): void
    {
        $id = $this->insertLog();

        $this->assertRejectedByDatabase(fn () => DB::table('registros_auditoria')->where('id', $id)->delete());

        $this->assertDatabaseHas('registros_auditoria', ['id' => $id]);
    }
}
