<?php

namespace Tests\Unit\Http\Resources;

use App\Http\Resources\CategoriaRecurso;
use App\Models\CategoriaEquipo;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

// Comprueba los campos de la categoría y que use el conteo de equipos ya cargado

#[CoversClass(CategoriaRecurso::class)]
class CategoriaRecursoTest extends TestCase
{
    public function test_ca051_usa_el_conteo_de_equipos_cargado_en_el_listado(): void
    {
        $categoria = (new CategoriaEquipo)->forceFill([
            'id' => 1, 'nombre' => 'Excavadoras', 'descripcion' => null, 'esta_activo' => true, 'equipos_count' => 4,
        ]);

        $datos = (new CategoriaRecurso($categoria))->resolve();

        $this->assertSame(4, $datos['cantidad_equipos']);
    }

    public function test_expone_los_campos_de_la_categoria(): void
    {
        $categoria = (new CategoriaEquipo)->forceFill([
            'id' => 1, 'nombre' => 'Excavadoras', 'descripcion' => 'Equipos de excavación', 'esta_activo' => false, 'equipos_count' => 0,
        ]);

        $datos = (new CategoriaRecurso($categoria))->resolve();

        $this->assertSame('Excavadoras', $datos['nombre']);
        $this->assertSame('Equipos de excavación', $datos['descripcion']);
        $this->assertFalse($datos['esta_activo']);
    }
}
