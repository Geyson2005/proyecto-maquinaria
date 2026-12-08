<?php

namespace Tests\Unit\Http\Resources;

use App\Http\Resources\EquipoRecurso;
use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(EquipoRecurso::class)]
class EquipoRecursoTest extends TestCase
{
    private function equipo(array $atributos = []): Equipo
    {
        return (new Equipo)->forceFill(array_merge([
            'id' => 7,
            'codigo' => 'EXC-001',
            'nombre' => 'Excavadora hidráulica 320',
            'categoria_id' => 3,
            'marca' => 'Caterpillar',
            'modelo' => '320 GC',
            'numero_serie' => 'CAT320-0001',
            'descripcion' => 'Excavadora de oruga',
            'ubicacion' => 'Patio central',
            'estado' => 'disponible',
            'tarifa_diaria' => 950,
            'creado_por' => 1,
            'actualizado_por' => null,
        ], $atributos));
    }

    public function test_ca062_expone_todos_los_datos_del_equipo_y_su_estado_actual(): void
    {
        $datos = (new EquipoRecurso($this->equipo()))->resolve();

        $this->assertSame(7, $datos['id']);
        $this->assertSame('EXC-001', $datos['codigo']);
        $this->assertSame('Caterpillar', $datos['marca']);
        $this->assertSame('320 GC', $datos['modelo']);
        $this->assertSame('CAT320-0001', $datos['numero_serie']);
        $this->assertSame('Patio central', $datos['ubicacion']);
        $this->assertSame('950.00', $datos['tarifa_diaria']);
        $this->assertSame('disponible', $datos['estado']);
        $this->assertSame('Disponible', $datos['etiqueta_estado']);
    }

    public function test_ca071_sin_estado_efectivo_calculado_usa_el_estado_almacenado(): void
    {
        $datos = (new EquipoRecurso($this->equipo(['estado' => 'mantenimiento'])))->resolve();

        $this->assertSame('mantenimiento', $datos['estado_efectivo']);
        $this->assertSame('Mantenimiento', $datos['etiqueta_estado_efectivo']);
    }

    public function test_ca071_usa_el_estado_efectivo_reservado_cuando_se_calculo(): void
    {
        $equipo = $this->equipo();
        $equipo->setAttribute('estado_efectivo', 'reservado');

        $datos = (new EquipoRecurso($equipo))->resolve();

        $this->assertSame('disponible', $datos['estado']);
        $this->assertSame('reservado', $datos['estado_efectivo']);
        $this->assertSame('Reservado', $datos['etiqueta_estado_efectivo']);
    }

    public function test_ca062_la_categoria_solo_se_incluye_cuando_esta_cargada(): void
    {
        $this->assertArrayNotHasKey('categoria', (new EquipoRecurso($this->equipo()))->resolve());

        $equipo = $this->equipo();
        $equipo->setRelation('categoria', (new CategoriaEquipo)->forceFill(['id' => 3, 'nombre' => 'Excavadoras', 'esta_activo' => true]));

        $datos = (new EquipoRecurso($equipo))->resolve();

        $this->assertSame(['id' => 3, 'nombre' => 'Excavadoras', 'esta_activo' => true], $datos['categoria']);
    }
}
