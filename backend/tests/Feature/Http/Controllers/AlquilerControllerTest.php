<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\AlquilerController;
use App\Models\Alquiler;
use App\Models\BloqueoDisponibilidad;
use App\Models\Cliente;
use App\Models\DetalleAlquiler;
use App\Models\Equipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractuaConAlquileres;
use Tests\TestCase;

#[CoversClass(AlquilerController::class)]
class AlquilerControllerTest extends TestCase
{
    use InteractuaConAlquileres;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-01');
    }

    private function equipo(): Equipo
    {
        return Equipo::factory()->create(['tarifa_diaria' => 100]);
    }

    public function test_ca137_el_listado_es_paginado_e_incluye_cliente_equipos_y_estado_de_seguimiento(): void
    {
        foreach (range(1, 3) as $ignorado) {
            $this->crearAlquiler([$this->equipo()]);
        }

        $this->actingAs($this->encargado())
            ->getJson('/api/v1/alquileres?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonStructure(['data' => [[
                'id', 'codigo', 'estado', 'etiqueta_estado', 'estado_seguimiento', 'etiqueta_seguimiento', 'dias_atraso',
                'monto_total', 'cliente' => ['id', 'nombre'], 'detalles' => [['equipos' => ['codigo']]],
            ]]]);
    }

    public function test_ca139_el_listado_se_filtra_por_seguimiento_cliente_periodo_y_texto(): void
    {
        $this->fijarHoy('2026-12-10');
        $andina = Cliente::factory()->create(['nombre' => 'Constructora Andina']);
        Alquiler::factory()->entreFechas('2026-11-01', '2026-12-05')->activo()->create(['codigo' => 'ALQ-VEN', 'cliente_id' => $andina->id]);
        Alquiler::factory()->entreFechas('2026-11-01', '2026-12-12')->activo()->create(['codigo' => 'ALQ-PRO']);
        Alquiler::factory()->entreFechas('2026-11-01', '2026-12-20')->create(['codigo' => 'ALQ-PEN']);
        $encargado = $this->encargado();

        $this->actingAs($encargado)->getJson('/api/v1/alquileres?estado_seguimiento=atrasado')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.codigo', 'ALQ-VEN')
            ->assertJsonPath('data.0.etiqueta_seguimiento', 'Vencido')
            ->assertJsonPath('data.0.dias_atraso', 5);

        $this->actingAs($encargado)->getJson('/api/v1/alquileres?estado_seguimiento=proximo_vencer')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.codigo', 'ALQ-PRO');

        $this->actingAs($encargado)->getJson('/api/v1/alquileres?estado_seguimiento=pendiente')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.codigo', 'ALQ-PEN');

        $this->actingAs($encargado)->getJson("/api/v1/alquileres?cliente_id={$andina->id}")
            ->assertOk()->assertJsonCount(1, 'data');

        $this->actingAs($encargado)->getJson('/api/v1/alquileres?busqueda=andina')
            ->assertOk()->assertJsonCount(1, 'data');

        $this->actingAs($encargado)->getJson('/api/v1/alquileres?busqueda=ALQ-PEN')
            ->assertOk()->assertJsonCount(1, 'data');

        $this->actingAs($encargado)->getJson('/api/v1/alquileres?desde=2026-12-15&hasta=2026-12-31')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.codigo', 'ALQ-PEN');
    }

    public function test_ca137_el_listado_muestra_primero_el_mas_reciente_y_rechaza_filtros_invalidos(): void
    {
        $primero = $this->crearAlquiler([$this->equipo()]);
        $segundo = $this->crearAlquiler([$this->equipo()]);
        $encargado = $this->encargado();

        $this->actingAs($encargado)->getJson('/api/v1/alquileres')
            ->assertOk()->assertJsonPath('data.0.id', $segundo->id)->assertJsonPath('data.1.id', $primero->id);

        $this->actingAs($encargado)->getJson('/api/v1/alquileres?estado_seguimiento=raro')->assertStatus(422)->assertJsonValidationErrors(['estado_seguimiento']);
        $this->actingAs($encargado)->getJson('/api/v1/alquileres?per_page=101')->assertStatus(422)->assertJsonValidationErrors(['per_page']);
        $this->actingAs($encargado)->getJson('/api/v1/alquileres?desde=2026-12-10&hasta=2026-12-01')->assertStatus(422)->assertJsonValidationErrors(['hasta']);
    }

    public function test_ca137_solo_el_administrador_y_el_encargado_consultan_los_alquileres(): void
    {
        $this->actingAs($this->administrador())->getJson('/api/v1/alquileres')->assertOk();
        $this->actingAs($this->encargado())->getJson('/api/v1/alquileres')->assertOk();
        $this->actingAs($this->tecnico())->getJson('/api/v1/alquileres')->assertForbidden();
        $this->actingAs($this->asistente())->getJson('/api/v1/alquileres')->assertForbidden();
    }

    public function test_ca129_la_ficha_muestra_los_equipos_con_su_estado_y_las_listas_de_entregas_y_devoluciones(): void
    {
        $equipo = $this->equipo();
        $alquiler = $this->crearAlquiler([$equipo], 'activo');

        $this->actingAs($this->encargado())
            ->getJson("/api/v1/alquileres/{$alquiler->id}")
            ->assertOk()
            ->assertJsonPath('data.codigo', $alquiler->codigo)
            ->assertJsonPath('data.etiqueta_estado', 'Activo')
            ->assertJsonPath('data.detalles.0.equipos.codigo', $equipo->codigo)
            ->assertJsonPath('data.detalles.0.estado', 'entregado')
            ->assertJsonPath('data.entregas', [])
            ->assertJsonPath('data.devoluciones', [])
            ->assertJsonPath('data.incidencias', []);

        $this->actingAs($this->encargado())->getJson('/api/v1/alquileres/999999')->assertNotFound()->assertJsonPath('codigo', 'NOT_FOUND');
    }

    public function test_ca121_ca124_crea_el_alquiler_desde_una_reserva_activa_y_calcula_el_monto(): void
    {
        $equipo = $this->equipo();
        $reserva = $this->crearReservaActiva([$equipo]);

        $this->actingAs($this->encargado())
            ->postJson('/api/v1/alquileres', ['reserva_id' => $reserva->id])
            ->assertCreated()
            ->assertJsonPath('data.estado', 'pendiente_entrega')
            ->assertJsonPath('data.reserva.codigo', $reserva->codigo)
            ->assertJsonPath('data.detalles.0.equipos.codigo', $equipo->codigo)
            ->assertJsonPath('data.monto_total', '600.00')
            ->assertJsonPath('data.origen_monto', 'calculado');

        $this->assertSame('convertida', $reserva->fresh()->estado->value);
    }

    public function test_ca121_una_reserva_que_no_esta_activa_se_rechaza_con_422(): void
    {
        $reserva = $this->crearReservaActiva([$this->equipo()]);
        $reserva->forceFill(['estado' => 'vencida'])->save();

        $this->actingAs($this->encargado())
            ->postJson('/api/v1/alquileres', ['reserva_id' => $reserva->id])
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'RESERVA_NO_ACTIVA');
    }

    public function test_ca126_si_el_equipo_dejo_de_ser_apto_la_conversion_responde_409_con_el_detalle(): void
    {
        $equipo = $this->equipo();
        $reserva = $this->crearReservaActiva([$equipo]);
        $equipo->forceFill(['estado' => 'mantenimiento'])->save();

        $this->actingAs($this->encargado())
            ->postJson('/api/v1/alquileres', ['reserva_id' => $reserva->id])
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'EQUIPO_NO_DISPONIBLE')
            ->assertJsonPath('indisponible.0.codigo', $equipo->codigo)
            ->assertJsonPath('indisponible.0.motivos.0.codigo', 'MANTENIMIENTO');

        $this->assertDatabaseCount('alquileres', 0);
    }

    public function test_ca122_crea_un_alquiler_directo_con_monto_manual_o_calculado(): void
    {
        $cliente = Cliente::factory()->create();
        $encargado = $this->encargado();

        $this->actingAs($encargado)
            ->postJson('/api/v1/alquileres', $this->datosAlquilerDirecto($cliente, [$this->equipo()->id]))
            ->assertCreated()
            ->assertJsonPath('data.reserva', null)
            ->assertJsonPath('data.cliente.id', $cliente->id)
            ->assertJsonPath('data.monto_total', '600.00');

        $this->actingAs($encargado)
            ->postJson('/api/v1/alquileres', $this->datosAlquilerDirecto($cliente, [$this->equipo()->id], ['monto_total' => 1234.5]))
            ->assertCreated()
            ->assertJsonPath('data.monto_total', '1234.50')
            ->assertJsonPath('data.origen_monto', 'manual');
    }

    public static function datosInvalidos(): array
    {
        return [
            'sin periodo' => [['fecha_inicio' => null, 'fecha_devolucion_prevista' => null], ['fecha_devolucion_prevista', 'fecha_inicio']],
            'fecha prevista antes del inicio' => [['fecha_devolucion_prevista' => '2026-12-01'], ['fecha_devolucion_prevista']],
            'sin cliente' => [['cliente_id' => null], ['cliente_id']],
            'cliente inexistente' => [['cliente_id' => 999999], ['cliente_id']],
            'sin equipos' => [['ids_equipos' => []], ['ids_equipos']],
            'monto negativo' => [['monto_total' => -1], ['monto_total']],
        ];
    }

    #[DataProvider('datosInvalidos')]
    public function test_ca123_los_datos_invalidos_se_rechazan_con_errores_por_campo(array $cambios, array $campos): void
    {
        $datos = array_merge($this->datosAlquilerDirecto(Cliente::factory()->create(), [$this->equipo()->id]), $cambios);

        $this->actingAs($this->encargado())
            ->postJson('/api/v1/alquileres', $datos)
            ->assertStatus(422)
            ->assertJsonValidationErrors($campos);

        $this->assertDatabaseCount('alquileres', 0);
    }

    public function test_ca123_una_fecha_de_inicio_pasada_y_un_cliente_desactivado_se_rechazan_con_422(): void
    {
        $equipo = $this->equipo();
        $encargado = $this->encargado();

        $this->actingAs($encargado)
            ->postJson('/api/v1/alquileres', $this->datosAlquilerDirecto(Cliente::factory()->create(), [$equipo->id], ['fecha_inicio' => '2026-10-31']))
            ->assertStatus(422)->assertJsonValidationErrors(['fecha_inicio']);

        $this->actingAs($encargado)
            ->postJson('/api/v1/alquileres', $this->datosAlquilerDirecto(Cliente::factory()->inactivo()->create(), [$equipo->id]))
            ->assertStatus(422)->assertJsonValidationErrors(['cliente_id']);
    }

    public function test_ca125_si_el_equipo_esta_ocupado_responde_409_con_el_detalle_y_no_crea_nada(): void
    {
        $equipo = $this->equipo();
        $this->bloquear($equipo, '2026-12-12', '2026-12-13', 'reserva');

        $this->actingAs($this->encargado())
            ->postJson('/api/v1/alquileres', $this->datosAlquilerDirecto(Cliente::factory()->create(), [$equipo->id]))
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'EQUIPO_NO_DISPONIBLE')
            ->assertJsonPath('indisponible.0.codigo', $equipo->codigo)
            ->assertJsonPath('indisponible.0.motivos.0.codigo', 'RESERVADO');

        $this->assertDatabaseCount('alquileres', 0);
    }

    public function test_ca127_dos_alquileres_para_el_mismo_equipo_y_periodo_solo_aceptan_el_primero(): void
    {
        $datos = $this->datosAlquilerDirecto(Cliente::factory()->create(), [$this->equipo()->id]);
        $encargado = $this->encargado();

        $this->actingAs($encargado)->postJson('/api/v1/alquileres', $datos)->assertCreated();
        $this->actingAs($encargado)->postJson('/api/v1/alquileres', $datos)->assertStatus(409)->assertJsonPath('codigo', 'EQUIPO_NO_DISPONIBLE');

        $this->assertDatabaseCount('alquileres', 1);
        $this->assertSame(1, BloqueoDisponibilidad::query()->count());
    }

    public function test_ca121_los_campos_protegidos_no_se_asignan_en_masa(): void
    {
        $encargado = $this->encargado();
        $datos = array_merge(
            $this->datosAlquilerDirecto(Cliente::factory()->create(), [$this->equipo()->id]),
            ['estado' => 'finalizado', 'codigo' => 'ALQ-000001', 'creado_por' => 999, 'cancelado_por' => 999, 'origen_monto' => 'calculado'],
        );

        $this->actingAs($encargado)
            ->postJson('/api/v1/alquileres', $datos)
            ->assertCreated()
            ->assertJsonPath('data.estado', 'pendiente_entrega')
            ->assertJsonPath('data.creado_por', $encargado->id)
            ->assertJsonPath('data.cancelado_por', null);
    }

    public function test_ca121_solo_el_administrador_y_el_encargado_crean_alquileres(): void
    {
        $datos = $this->datosAlquilerDirecto(Cliente::factory()->create(), [$this->equipo()->id]);

        $this->actingAs($this->tecnico())->postJson('/api/v1/alquileres', $datos)->assertForbidden();
        $this->actingAs($this->asistente())->postJson('/api/v1/alquileres', $datos)->assertForbidden();

        $this->assertDatabaseCount('alquileres', 0);
    }

    public function test_ca130_cancela_un_alquiler_pendiente_con_motivo_y_libera_la_disponibilidad(): void
    {
        $alquiler = $this->crearAlquiler([$this->equipo()]);
        $quien = $this->encargado();

        $this->actingAs($quien)
            ->postJson("/api/v1/alquileres/{$alquiler->id}/cancelar", ['motivo' => 'El cliente desistió'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'cancelado')
            ->assertJsonPath('data.motivo_cancelacion', 'El cliente desistió')
            ->assertJsonPath('data.cancelado_por', $quien->id);

        $this->assertSame(0, BloqueoDisponibilidad::query()->activo()->count());
    }

    public function test_ca130_cancelar_sin_motivo_responde_422_y_el_alquiler_sigue_pendiente(): void
    {
        $alquiler = $this->crearAlquiler([$this->equipo()]);

        $this->actingAs($this->encargado())
            ->postJson("/api/v1/alquileres/{$alquiler->id}/cancelar", [])
            ->assertStatus(422)
            ->assertJsonPath('errors.motivo.0', 'Debe indicar el motivo de la cancelación.');

        $this->assertSame('pendiente_entrega', $alquiler->fresh()->estado->value);
    }

    public function test_ca130_un_alquiler_con_entregas_o_activo_no_se_cancela(): void
    {
        $encargado = $this->encargado();
        $activo = $this->crearAlquiler([$this->equipo()], 'activo');
        $parcial = $this->crearAlquiler([$this->equipo(), $this->equipo()]);
        DetalleAlquiler::query()->where('alquiler_id', $parcial->id)->orderBy('id')->first()
            ->forceFill(['estado' => 'entregado', 'fecha_entrega' => '2026-12-10'])->save();

        $this->actingAs($encargado)->postJson("/api/v1/alquileres/{$activo->id}/cancelar", ['motivo' => 'x'])
            ->assertStatus(422)->assertJsonPath('codigo', 'ALQUILER_NO_CANCELABLE');

        $this->actingAs($encargado)->postJson("/api/v1/alquileres/{$parcial->id}/cancelar", ['motivo' => 'x'])
            ->assertStatus(409)->assertJsonPath('codigo', 'ALQUILER_TIENE_ENTREGAS');
    }

    public function test_ca130_el_tecnico_y_el_asistente_no_cancelan_alquileres(): void
    {
        $alquiler = $this->crearAlquiler([$this->equipo()]);

        foreach ([$this->tecnico(), $this->asistente()] as $usuario) {
            $this->actingAs($usuario)->postJson("/api/v1/alquileres/{$alquiler->id}/cancelar", ['motivo' => 'x'])->assertForbidden();
        }

        $this->assertSame('pendiente_entrega', $alquiler->fresh()->estado->value);
    }
}
