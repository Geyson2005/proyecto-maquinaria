<?php

namespace Tests\Unit\Http\Resources;

use App\Http\Resources\DisponibilidadRecurso;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(DisponibilidadRecurso::class)]
class DisponibilidadRecursoTest extends TestCase
{
    public function test_ca078_devuelve_el_resultado_preparado_por_el_servicio(): void
    {
        $resultado = [
            'equipos' => ['id' => 7, 'codigo' => 'EXC-001', 'categoria' => null, 'estado' => 'disponible'],
            'disponible' => false,
            'motivos' => [['codigo' => 'RESERVADO', 'etiqueta' => 'Reservado', 'desde' => '2026-11-10', 'hasta' => '2026-11-15']],
        ];

        $this->assertSame($resultado, (new DisponibilidadRecurso($resultado))->resolve());
    }
}
