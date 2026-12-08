<?php

namespace Tests\Feature\Database\Migrations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CompruebaRestriccionesBaseDatos;
use Tests\TestCase;

class UsuarioTablaTest extends TestCase
{
    use CompruebaRestriccionesBaseDatos;
    use RefreshDatabase;

    public function test_ca016_correo_es_unico(): void
    {
        $this->insertUserRow('repetido@example.test');

        $this->assertRejectedByDatabase(fn () => $this->insertUserRow('repetido@example.test', 'encargado_alquileres'));
    }

    public function test_ca016_correo_es_unico_sin_distinguir_mayusculas(): void
    {
        $this->insertUserRow('Mixto@Example.Test');

        $this->assertRejectedByDatabase(fn () => $this->insertUserRow('mixto@example.test'));

        $this->assertDatabaseCount('users', 1);
    }
}
