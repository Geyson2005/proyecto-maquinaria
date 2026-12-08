<?php

namespace Tests\Feature\Database\Migrations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CompruebaRestriccionesBaseDatos;
use Tests\TestCase;

class EquipoCategoriasTablaTest extends TestCase
{
    use CompruebaRestriccionesBaseDatos;
    use RefreshDatabase;

    public function test_ca050_nombre_es_unico_sin_distinguir_mayusculas(): void
    {
        $usuarioId = $this->insertUserRow();
        DB::table('categorias_equipos')->insert($this->categoryRow($usuarioId, 'Excavadoras'));

        $this->assertRejectedByDatabase(
            fn () => DB::table('categorias_equipos')->insert($this->categoryRow($usuarioId, 'excavadoras'))
        );

        $this->assertDatabaseCount('categorias_equipos', 1);
    }
}
