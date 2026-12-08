<?php

namespace Tests\Feature;

use App\Models\Equipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\InteractuaConEquipos;
use Tests\TestCase;

class ListadosAceptacionTest extends TestCase
{
    use InteractuaConEquipos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->administrador());
    }

    public function test_ca192_ca193_ca194_filtra_por_texto_y_estado_y_devuelve_una_lista_vacia_sin_coincidencias(): void
    {
        $equipo = Equipo::factory()->create(['nombre' => 'Taladro industrial']);
        Equipo::factory()->create(['nombre' => 'Taladro manual', 'estado' => 'inactivo']);
        Equipo::factory()->create(['nombre' => 'Mezcladora']);
        $this->getJson('/api/v1/equipos?busqueda=Taladro')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/equipos?busqueda=Taladro&estado=disponible')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $equipo->id);
        $this->getJson('/api/v1/equipos?busqueda=inexistente')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_ca195_ca196_ca197_pagina_con_limite_y_carga_las_relaciones_sin_consultas_por_fila(): void
    {
        Equipo::factory()->count(16)->create();
        $una = $this->contarConsultas(fn () => $this->getJson('/api/v1/equipos?per_page=1')->assertOk()->assertJsonCount(1, 'data'));
        $pagina = $this->contarConsultas(fn () => $this->getJson('/api/v1/equipos')->assertOk()->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)->assertJsonStructure(['links', 'data' => [['categoria']]]));
        $this->assertLessThanOrEqual($una, $pagina);
        $this->getJson('/api/v1/equipos?per_page=101')->assertJsonValidationErrors('per_page');
        $this->getJson('/api/v1/equipos?page=99')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_ca198_el_percentil_95_de_las_consultas_locales_no_supera_tres_segundos(): void
    {
        Equipo::factory()->count(3)->create();
        $tiempos = [];
        foreach (range(1, 20) as $intento) {
            $inicio = hrtime(true);
            $this->getJson($intento % 2 ? '/api/v1/equipos' : '/api/v1/panel')->assertOk();
            $tiempos[] = (hrtime(true) - $inicio) / 1e9;
        }
        sort($tiempos);
        $this->assertLessThanOrEqual(3, $tiempos[18]);
    }

    public function test_ca224_los_modulos_internos_responden_sin_conexion_a_botpress(): void
    {
        Http::preventStrayRequests();
        Http::fake();
        foreach (['equipos', 'clientes', 'solicitudes-alquiler', 'reservas', 'alquileres', 'pagos', 'incidencias', 'mantenimientos', 'panel'] as $ruta) {
            $this->getJson('/api/v1/'.$ruta)->assertOk();
        }
        Http::assertNothingSent();
    }
}
