<?php

namespace Tests\Unit\Http\Resources;

use App\Http\Resources\HistorialEstadoEquipoRecurso;
use App\Models\HistorialEstadoEquipo;
use App\Models\Usuario;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(HistorialEstadoEquipoRecurso::class)]
class EquipoEstadoHistorialRecursoTest extends TestCase
{
    private function evento(array $atributos = []): HistorialEstadoEquipo
    {
        return (new HistorialEstadoEquipo)->forceFill(array_merge([
            'id' => 1,
            'equipo_id' => 7,
            'estado_anterior' => null,
            'estado_nuevo' => 'disponible',
            'motivo' => 'Registro inicial del equipo',
            'cambiado_por' => 2,
            'created_at' => '2026-11-05 10:00:00',
        ], $atributos));
    }

    public function test_ca087_el_estado_inicial_tiene_titulo_sin_origen_y_el_tipo_de_cambio_de_estado(): void
    {
        $datos = (new HistorialEstadoEquipoRecurso($this->evento()))->resolve();

        $this->assertSame('cambio_estado', $datos['tipo']);
        $this->assertSame('Estado inicial: Disponible', $datos['titulo']);
        $this->assertNull($datos['estado_anterior']);
        $this->assertSame('disponible', $datos['estado_nuevo']);
        $this->assertIsString($datos['ocurrido_en']);
    }

    public function test_ca087_un_cambio_de_estado_muestra_el_origen_y_el_destino(): void
    {
        $datos = (new HistorialEstadoEquipoRecurso(
            $this->evento(['estado_anterior' => 'disponible', 'estado_nuevo' => 'mantenimiento']),
        ))->resolve();

        $this->assertSame('Cambio de estado: Disponible → Mantenimiento', $datos['titulo']);
    }

    public function test_ca075_el_detalle_es_el_motivo_del_cambio(): void
    {
        $datos = (new HistorialEstadoEquipoRecurso($this->evento(['motivo' => 'Cambio de aceite'])))->resolve();

        $this->assertSame('Cambio de aceite', $datos['detalle']);
    }

    public function test_ca075_el_actor_solo_aparece_cuando_esta_cargado(): void
    {
        $this->assertArrayNotHasKey('actor', (new HistorialEstadoEquipoRecurso($this->evento()))->resolve());

        $evento = $this->evento();
        $evento->setRelation('responsableCambio', (new Usuario)->forceFill(['id' => 2, 'nombre' => 'Ana Admin']));

        $this->assertSame(['id' => 2, 'nombre' => 'Ana Admin'], (new HistorialEstadoEquipoRecurso($evento))->resolve()['actor']);
    }
}
