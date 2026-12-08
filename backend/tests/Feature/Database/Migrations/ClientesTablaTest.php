<?php

namespace Tests\Feature\Database\Migrations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CompruebaRestriccionesBaseDatos;
use Tests\TestCase;

class ClientesTablaTest extends TestCase
{
    use CompruebaRestriccionesBaseDatos;
    use RefreshDatabase;

    public function test_ca038_documento_es_unico_por_tipo_y_numero(): void
    {
        $usuarioId = $this->insertUserRow();
        DB::table('clientes')->insert($this->customerRow($usuarioId));

        $this->assertRejectedByDatabase(fn () => DB::table('clientes')->insert($this->customerRow($usuarioId)));

        DB::table('clientes')->insert($this->customerRow($usuarioId, ['tipo_documento' => 'ce']));

        $this->assertDatabaseCount('clientes', 2);
    }
}
