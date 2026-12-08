<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\ClienteController;
use App\Models\Cliente;
use App\Models\Equipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConAlquileres;
use Tests\TestCase;

#[CoversClass(ClienteController::class)]
class ClienteControllerAlquileresTest extends TestCase
{
    use InteractuaConAlquileres;
    use RefreshDatabase;

    public function test_ca046_el_historial_lista_los_alquileres_del_cliente_del_mas_reciente_al_mas_antiguo(): void
    {
        $cliente = Cliente::factory()->create();
        $antiguo = $this->crearAlquiler([Equipo::factory()->create()], 'pendiente', '2026-12-01', '2026-12-05', $cliente);
        $reciente = $this->crearAlquiler([Equipo::factory()->create(['codigo' => 'EXC-009'])], 'activo', '2026-12-10', '2026-12-15', $cliente);
        $this->crearAlquiler([Equipo::factory()->create()]);

        $this->actingAs($this->encargado())
            ->getJson("/api/v1/clientes/{$cliente->id}/alquileres")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $reciente->id)
            ->assertJsonPath('data.0.codigo', $reciente->codigo)
            ->assertJsonPath('data.0.fecha_inicio', '2026-12-10')
            ->assertJsonPath('data.0.fecha_devolucion_prevista', '2026-12-15')
            ->assertJsonPath('data.0.etiqueta_estado', 'Activo')
            ->assertJsonPath('data.0.detalles.0.equipos.codigo', 'EXC-009')
            ->assertJsonPath('data.1.id', $antiguo->id);
    }

    public function test_ca046_un_cliente_sin_alquileres_muestra_el_estado_vacio_y_uno_desactivado_conserva_su_historial(): void
    {
        $encargado = $this->encargado();
        $sinAlquileres = Cliente::factory()->create();
        $inactivo = Cliente::factory()->inactivo()->create();
        $this->crearAlquiler([Equipo::factory()->create()], 'pendiente', '2026-12-01', '2026-12-05', $inactivo);

        $this->actingAs($encargado)->getJson("/api/v1/clientes/{$sinAlquileres->id}/alquileres")
            ->assertOk()->assertJsonPath('data', [])->assertJsonPath('meta.total', 0);

        $this->actingAs($encargado)->getJson("/api/v1/clientes/{$inactivo->id}/alquileres")
            ->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_ca046_el_historial_es_paginado(): void
    {
        $cliente = Cliente::factory()->create();

        foreach (range(1, 3) as $ignorado) {
            $this->crearAlquiler([Equipo::factory()->create()], 'pendiente', '2026-12-01', '2026-12-05', $cliente);
        }

        $this->actingAs($this->encargado())
            ->getJson("/api/v1/clientes/{$cliente->id}/alquileres?per_page=2&page=2")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total', 3);
    }

    public function test_ca046_el_tecnico_no_consulta_el_historial_y_un_cliente_inexistente_responde_404(): void
    {
        $cliente = Cliente::factory()->create();

        $this->actingAs($this->tecnico())->getJson("/api/v1/clientes/{$cliente->id}/alquileres")->assertForbidden();
        $this->actingAs($this->encargado())->getJson('/api/v1/clientes/999999/alquileres')->assertNotFound();
    }
}
