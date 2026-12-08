<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\ReservaController;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\Reserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractuaConReservas;
use Tests\TestCase;

#[CoversClass(ReservaController::class)]
class ReservaControllerCancelacionTest extends TestCase
{
    use InteractuaConReservas;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-01');
    }

    private function reservar(Equipo $equipo)
    {
        return $this->actingAs($this->encargado())
            ->postJson('/api/v1/reservas', $this->datosReservaDirecta(Cliente::factory()->create(), [$equipo->id]))
            ->assertCreated()
            ->json('data.id');
    }

    public function test_ca109_cancela_la_reserva_con_motivo_y_registra_quien_y_cuando(): void
    {
        $id = $this->reservar(Equipo::factory()->create());
        $quien = $this->administrador();

        $this->actingAs($quien)
            ->postJson("/api/v1/reservas/{$id}/cancelar", ['motivo' => 'El cliente desistió'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'cancelado')
            ->assertJsonPath('data.etiqueta_estado', 'Cancelada')
            ->assertJsonPath('data.motivo_cancelacion', 'El cliente desistió')
            ->assertJsonPath('data.cancelador.id', $quien->id);

        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'reserva.cancelada', 'entidad_id' => $id]);
    }

    public function test_ca110_el_motivo_es_obligatorio_y_la_reserva_sigue_activa(): void
    {
        $id = $this->reservar(Equipo::factory()->create());
        $encargado = $this->encargado();

        $this->actingAs($encargado)->postJson("/api/v1/reservas/{$id}/cancelar", [])
            ->assertStatus(422)->assertJsonPath('errors.motivo.0', 'Debe indicar el motivo de la cancelación.');

        $this->actingAs($encargado)->postJson("/api/v1/reservas/{$id}/cancelar", ['motivo' => '   '])
            ->assertStatus(422)->assertJsonValidationErrors(['motivo']);

        $this->assertSame('activo', Reserva::query()->findOrFail($id)->estado->value);
    }

    public function test_ca111_al_cancelar_el_equipo_vuelve_a_estar_disponible_en_el_periodo(): void
    {
        $equipo = Equipo::factory()->create();
        $id = $this->reservar($equipo);
        $encargado = $this->encargado();

        $this->actingAs($encargado)->getJson("/api/v1/equipos/{$equipo->id}/disponibilidad?inicio=2026-12-12&fin=2026-12-13")
            ->assertJsonPath('data.disponible', false);

        $this->actingAs($encargado)->postJson("/api/v1/reservas/{$id}/cancelar", ['motivo' => 'Cambio de planes'])->assertOk();

        $this->actingAs($encargado)->getJson("/api/v1/equipos/{$equipo->id}/disponibilidad?inicio=2026-12-12&fin=2026-12-13")
            ->assertOk()->assertJsonPath('data.disponible', true);

        $this->assertDatabaseCount('bloqueos_disponibilidad', 1);
    }

    public static function estadosNoCancelables(): array
    {
        return [
            'cancelada' => ['cancelado'],
            'convertida' => ['convertida'],
            'vencida' => ['vencida'],
        ];
    }

    #[DataProvider('estadosNoCancelables')]
    public function test_ca112_una_reserva_que_no_esta_activa_no_se_puede_cancelar(string $estado): void
    {
        $fabrica = Reserva::factory();
        $reserva = match ($estado) {
            'cancelado' => $fabrica->cancelado()->create(),
            'convertida' => $fabrica->convertida()->create(),
            default => $fabrica->vencida()->create(),
        };

        $this->actingAs($this->encargado())
            ->postJson("/api/v1/reservas/{$reserva->id}/cancelar", ['motivo' => 'Motivo'])
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'RESERVA_NO_CANCELABLE');

        $this->assertSame($estado, $reserva->fresh()->estado->value);
    }

    public function test_ca109_el_tecnico_y_el_asistente_no_cancelan_reservas(): void
    {
        $id = $this->reservar(Equipo::factory()->create());

        foreach ([$this->tecnico(), $this->asistente()] as $usuario) {
            $this->actingAs($usuario)->postJson("/api/v1/reservas/{$id}/cancelar", ['motivo' => 'x'])->assertForbidden();
        }

        $this->assertSame('activo', Reserva::query()->findOrFail($id)->estado->value);
    }

    public function test_ca113_el_historial_lista_las_cancelaciones_con_motivo_usuario_y_fecha_de_la_mas_reciente_a_la_mas_antigua(): void
    {
        $quien = $this->encargado();
        $antigua = Reserva::factory()->cancelado()->create(['cancelado_en' => '2026-11-05 15:00:00', 'cancelado_por' => $quien->id, 'motivo_cancelacion' => 'Motivo antiguo']);
        $reciente = Reserva::factory()->cancelado()->create(['cancelado_en' => '2026-11-10 15:00:00', 'cancelado_por' => $quien->id, 'motivo_cancelacion' => 'Motivo reciente']);
        Reserva::factory()->create();

        $this->actingAs($quien)
            ->getJson('/api/v1/reservas/cancelaciones')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $reciente->id)
            ->assertJsonPath('data.0.motivo_cancelacion', 'Motivo reciente')
            ->assertJsonPath('data.0.cancelador.id', $quien->id)
            ->assertJsonPath('data.1.id', $antigua->id)
            ->assertJsonStructure(['data' => [['cancelado_en', 'cliente' => ['nombre'], 'detalles']]]);
    }

    public function test_ca113_el_historial_es_paginado(): void
    {
        Reserva::factory()->cancelado()->count(5)->create();

        $this->actingAs($this->encargado())
            ->getJson('/api/v1/reservas/cancelaciones?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total', 5);
    }

    public function test_ca114_el_historial_se_filtra_por_cliente_fechas_y_motivo(): void
    {
        $cliente = Cliente::factory()->create(['nombre' => 'Constructora Andina']);
        $deAndina = Reserva::factory()->cancelado()->create([
            'cliente_id' => $cliente->id, 'cancelado_en' => '2026-11-10 15:00:00', 'motivo_cancelacion' => 'El cliente desistió',
        ]);
        Reserva::factory()->cancelado()->create(['cancelado_en' => '2026-12-20 15:00:00', 'motivo_cancelacion' => 'Cambio de obra']);
        $encargado = $this->encargado();

        $this->actingAs($encargado)->getJson("/api/v1/reservas/cancelaciones?cliente_id={$cliente->id}")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $deAndina->id);

        $this->actingAs($encargado)->getJson('/api/v1/reservas/cancelaciones?desde=2026-11-01&hasta=2026-11-30')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $deAndina->id);

        $this->actingAs($encargado)->getJson('/api/v1/reservas/cancelaciones?busqueda=desistió')
            ->assertOk()->assertJsonCount(1, 'data');

        $this->actingAs($encargado)->getJson('/api/v1/reservas/cancelaciones?busqueda=andina')
            ->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_ca114_los_filtros_de_fecha_usan_los_dias_de_la_zona_horaria_del_negocio(): void
    {
        config(['maquinaria.zona_horaria' => 'America/Lima']);
        // 03:00 UTC del 13 son las 22:00 del 12 en Lima.
        $enLima = Reserva::factory()->cancelado()->create(['cancelado_en' => '2026-11-13 03:00:00']);

        $this->actingAs($this->encargado())->getJson('/api/v1/reservas/cancelaciones?desde=2026-11-12&hasta=2026-11-12')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $enLima->id);

        $this->actingAs($this->encargado())->getJson('/api/v1/reservas/cancelaciones?desde=2026-11-13&hasta=2026-11-13')
            ->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_ca114_los_filtros_invalidos_se_rechazan_y_el_tecnico_no_consulta_el_historial(): void
    {
        $this->actingAs($this->encargado())->getJson('/api/v1/reservas/cancelaciones?desde=2026-11-10&hasta=2026-11-01')
            ->assertStatus(422)->assertJsonValidationErrors(['hasta']);

        $this->actingAs($this->tecnico())->getJson('/api/v1/reservas/cancelaciones')->assertForbidden();
        $this->actingAs($this->asistente())->getJson('/api/v1/reservas/cancelaciones')->assertForbidden();
    }
}
