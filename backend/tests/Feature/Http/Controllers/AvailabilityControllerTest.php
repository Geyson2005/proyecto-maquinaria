<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\AvailabilityController;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Services\Availability\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractsWithEquipment;
use Tests\TestCase;


#[CoversClass(AvailabilityController::class)]
class AvailabilityControllerTest extends TestCase
{
    use InteractsWithEquipment;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-01');
    }

    private function consultar(string $parametros)
    {
        return $this->actingAs($this->encargado())->getJson("/api/v1/availability?{$parametros}");
    }

    private function consultarEquipo(Equipment $equipo, string $inicio, string $fin)
    {
        return $this->actingAs($this->encargado())
            ->getJson("/api/v1/equipment/{$equipo->id}/availability?start={$inicio}&end={$fin}");
    }

    public function test_ca077_un_equipo_sin_compromisos_aparece_disponible_para_todo_el_periodo(): void
    {
        Equipment::factory()->create(['code' => 'EXC-001', 'name' => 'Excavadora']);

        $this->consultar('start=2026-11-10&end=2026-11-15')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.available', true)
            ->assertJsonPath('data.0.reasons', [])
            ->assertJsonPath('data.0.equipment.code', 'EXC-001');
    }

    public function test_ca077_los_bloqueos_liberados_contiguos_o_fuera_del_rango_no_afectan(): void
    {
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-11-01', '2026-11-09', 'reserva');
        $this->bloquear($equipo, '2026-11-16', '2026-11-20', 'reserva');
        $this->bloquear($equipo, '2026-11-12', '2026-11-14', 'alquiler', liberado: true);

        $this->consultar('start=2026-11-10&end=2026-11-15')
            ->assertOk()
            ->assertJsonPath('data.0.available', true)
            ->assertJsonPath('data.0.reasons', []);
    }

    public function test_ca077_el_filtro_de_disponibles_devuelve_solo_los_equipos_aptos_en_el_rango(): void
    {
        $libre = Equipment::factory()->create(['code' => 'LIB-001']);
        $reservado = Equipment::factory()->create(['code' => 'RES-001']);
        $this->bloquear($reservado, '2026-11-12', '2026-11-14', 'reserva');
        Equipment::factory()->inactive()->create(['code' => 'INA-001']);
        Equipment::factory()->inMaintenance()->create(['code' => 'MAN-001']);

        $respuesta = $this->consultar('start=2026-11-10&end=2026-11-15&availability=available')->assertOk();

        $this->assertSame([$libre->code], array_column(array_column($respuesta->json('data'), 'equipment'), 'code'));
    }

    public function test_ca078_una_reserva_que_se_cruza_hace_al_equipo_no_disponible_con_motivo_y_fechas(): void
    {
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-11-12', '2026-11-14', 'reserva');

        $this->consultar('start=2026-11-10&end=2026-11-15')
            ->assertOk()
            ->assertJsonPath('data.0.available', false)
            ->assertJsonPath('data.0.reasons.0.code', 'RESERVED')
            ->assertJsonPath('data.0.reasons.0.label', 'Reservado')
            ->assertJsonPath('data.0.reasons.0.from', '2026-11-12')
            ->assertJsonPath('data.0.reasons.0.to', '2026-11-14');
    }

    public function test_ca078_un_alquiler_y_un_mantenimiento_se_informan_con_su_propio_motivo(): void
    {
        $this->bloquear(Equipment::factory()->create(['code' => 'ALQ-001']), '2026-11-12', '2026-11-14', 'alquiler');
        $this->bloquear(Equipment::factory()->create(['code' => 'TAL-001']), '2026-11-11', '2026-11-13', 'mantenimiento');

        $respuesta = $this->consultar('start=2026-11-10&end=2026-11-15')->assertOk();

        $motivos = [];
        foreach ($respuesta->json('data') as $resultado) {
            $motivos[$resultado['equipment']['code']] = [$resultado['reasons'][0]['code'], $resultado['reasons'][0]['label']];
        }

        $this->assertSame(['RENTED', 'Alquilado'], $motivos['ALQ-001']);
        $this->assertSame(['MAINTENANCE', 'En mantenimiento'], $motivos['TAL-001']);
    }

    public function test_ca078_un_equipo_puede_tener_varios_motivos_a_la_vez(): void
    {
        $equipo = Equipment::factory()->inMaintenance()->create();
        $this->bloquear($equipo, '2026-11-12', '2026-11-14', 'reserva');

        $respuesta = $this->consultar('start=2026-11-10&end=2026-11-15')->assertOk();

        $codigos = collect($respuesta->json('data.0.reasons'))->pluck('code')->sort()->values()->all();

        $this->assertSame(['MAINTENANCE', 'RESERVED'], $codigos);
    }

    public function test_ca078_los_motivos_nunca_exponen_datos_de_clientes_ni_de_otros_registros(): void
    {
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-11-12', '2026-11-14', 'reserva');

        $respuesta = $this->consultar('start=2026-11-10&end=2026-11-15')->assertOk();

        $this->assertSame(['code', 'label', 'from', 'to'], array_keys($respuesta->json('data.0.reasons.0')));
        $this->assertStringNotContainsString('customer', strtolower((string) $respuesta->getContent()));
    }

    public function test_ca078_un_bloqueo_sin_fecha_de_fin_deja_el_equipo_no_disponible_en_periodos_lejanos(): void
    {
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-11-05', null, 'mantenimiento');

        $this->consultar('start=2027-06-01&end=2027-06-05')
            ->assertOk()
            ->assertJsonPath('data.0.available', false)
            ->assertJsonPath('data.0.reasons.0.code', 'MAINTENANCE')
            ->assertJsonPath('data.0.reasons.0.to', null);
    }

    public function test_ca078_el_filtro_de_no_disponibles_devuelve_solo_los_equipos_con_algun_motivo(): void
    {
        Equipment::factory()->create(['code' => 'LIB-001']);
        $reservado = Equipment::factory()->create(['code' => 'RES-001']);
        $this->bloquear($reservado, '2026-11-12', '2026-11-14', 'reserva');
        Equipment::factory()->inactive()->create(['code' => 'INA-001']);

        $respuesta = $this->consultar('start=2026-11-10&end=2026-11-15&availability=unavailable')->assertOk();

        $codigos = array_column(array_column($respuesta->json('data'), 'equipment'), 'code');
        sort($codigos);

        $this->assertSame(['INA-001', 'RES-001'], $codigos);
    }

    
    public static function rangosInvalidos(): array
    {
        return [
            'fecha final anterior a la inicial' => ['start=2026-11-15&end=2026-11-10', 'end'],
            'falta la fecha inicial' => ['end=2026-11-10', 'start'],
            'falta la fecha final' => ['start=2026-11-10', 'end'],
            'formato de fecha inválido' => ['start=10/11/2026&end=15/11/2026', 'start'],
        ];
    }

    #[DataProvider('rangosInvalidos')]
    public function test_ca079_un_rango_invalido_se_rechaza_con_mensajes_de_validacion(string $parametros, string $campo): void
    {
        $this->consultar($parametros)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$campo]);
    }

    public function test_ca079_un_rango_que_excede_el_maximo_configurado_se_rechaza_y_el_limite_exacto_se_acepta(): void
    {
        config(['maquinaria.availability_max_range_days' => 30]);

        $this->consultar('start=2026-11-01&end=2026-12-01')
            ->assertStatus(422)
            ->assertJsonPath('errors.end.0', 'El rango de fechas no puede superar los 30 días.');

        $this->consultar('start=2026-11-01&end=2026-11-30')->assertOk();
    }

    public function test_ca080_se_filtra_por_categoria_por_equipo_y_por_texto(): void
    {
        $excavadoras = EquipmentCategory::factory()->create();
        $andamios = EquipmentCategory::factory()->create();
        $e1 = Equipment::factory()->create(['code' => 'EXC-001', 'name' => 'Excavadora grande', 'category_id' => $excavadoras->id]);
        Equipment::factory()->create(['code' => 'EXC-002', 'name' => 'Excavadora chica', 'category_id' => $excavadoras->id]);
        $a1 = Equipment::factory()->create(['code' => 'AND-001', 'name' => 'Andamio', 'category_id' => $andamios->id]);

        $rango = 'start=2026-11-10&end=2026-11-15';

        $this->consultar("{$rango}&category_id={$andamios->id}")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.equipment.code', 'AND-001');

        $this->consultar("{$rango}&equipment_id={$e1->id}")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.equipment.code', 'EXC-001');

        $this->consultar("{$rango}&search=chica")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.equipment.code', 'EXC-002');

        $this->consultar("{$rango}&category_id={$excavadoras->id}&equipment_id={$a1->id}")
            ->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_ca080_los_resultados_se_devuelven_paginados(): void
    {
        Equipment::factory()->count(5)->create();

        $this->consultar('start=2026-11-10&end=2026-11-15&per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 5);
    }

    public function test_ca080_los_filtros_invalidos_se_rechazan(): void
    {
        $rango = 'start=2026-11-10&end=2026-11-15';

        $this->consultar("{$rango}&category_id=99999")->assertStatus(422)->assertJsonValidationErrors(['category_id']);
        $this->consultar("{$rango}&equipment_id=99999")->assertStatus(422)->assertJsonValidationErrors(['equipment_id']);
        $this->consultar("{$rango}&availability=quizas")->assertStatus(422)->assertJsonValidationErrors(['availability']);
        $this->consultar("{$rango}&per_page=101")->assertStatus(422)->assertJsonValidationErrors(['per_page']);
    }

    public function test_ca080_la_consulta_de_un_equipo_concreto_devuelve_su_resultado_para_el_periodo(): void
    {
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-11-12', '2026-11-14', 'reserva');

        $this->actingAs($this->tecnico())
            ->getJson("/api/v1/equipment/{$equipo->id}/availability?start=2026-11-10&end=2026-11-15")
            ->assertOk()
            ->assertJsonPath('data.equipment.id', $equipo->id)
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.reasons.0.code', 'RESERVED');

        $this->actingAs($this->tecnico())
            ->getJson("/api/v1/equipment/{$equipo->id}/availability?start=2026-11-10")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['end']);
    }

    public function test_ca080_los_roles_internos_consultan_y_el_asistente_no(): void
    {
        foreach ([$this->admin(), $this->encargado(), $this->tecnico()] as $usuario) {
            $this->actingAs($usuario)->getJson('/api/v1/availability?start=2026-11-10&end=2026-11-15')->assertOk();
        }

        $this->actingAs($this->asistente())
            ->getJson('/api/v1/availability?start=2026-11-10&end=2026-11-15')
            ->assertForbidden();
    }

    public function test_ca072_un_equipo_en_mantenimiento_no_esta_disponible_con_el_motivo_en_mantenimiento(): void
    {
        $this->consultarEquipo(Equipment::factory()->inMaintenance()->create(), '2026-11-20', '2026-11-25')
            ->assertOk()
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.reasons.0.code', 'MAINTENANCE')
            ->assertJsonPath('data.reasons.0.label', 'En mantenimiento');
    }

    public function test_ca072_un_periodo_ya_terminado_no_se_ve_afectado_por_el_mantenimiento_actual(): void
    {
        $this->consultarEquipo(Equipment::factory()->inMaintenance()->create(), '2026-10-01', '2026-10-05')
            ->assertOk()
            ->assertJsonPath('data.available', true)
            ->assertJsonPath('data.reasons', []);
    }

    public function test_ca073_un_equipo_danado_no_esta_disponible_con_el_motivo_danado(): void
    {
        $this->consultarEquipo(Equipment::factory()->damaged()->create(), '2026-11-20', '2026-11-25')
            ->assertOk()
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.reasons.0.code', 'DAMAGED')
            ->assertJsonPath('data.reasons.0.label', 'Dañado');
    }

    public function test_ca073_un_periodo_ya_terminado_no_se_ve_afectado_por_el_estado_danado_actual(): void
    {
        $this->consultarEquipo(Equipment::factory()->damaged()->create(), '2026-10-01', '2026-10-05')
            ->assertOk()
            ->assertJsonPath('data.available', true);
    }

    public function test_ca074_un_equipo_inactivo_no_esta_disponible_con_el_motivo_inactivo(): void
    {
        $this->consultarEquipo(Equipment::factory()->inactive()->create(), '2026-11-20', '2026-11-25')
            ->assertOk()
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.reasons.0.code', 'INACTIVE')
            ->assertJsonPath('data.reasons.0.label', 'Inactivo');
    }

    public function test_ca074_un_equipo_inactivo_no_esta_disponible_en_ningun_periodo_ni_siquiera_pasado(): void
    {
        $this->consultarEquipo(Equipment::factory()->inactive()->create(), '2026-10-01', '2026-10-05')
            ->assertOk()
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.reasons.0.code', 'INACTIVE');
    }

    public function test_ca081_el_conflicto_de_solapamiento_tambien_se_informa_en_la_consulta(): void
    {
        $equipo = Equipment::factory()->create();
        $this->app->make(AvailabilityService::class)->createBlock($equipo, '2026-11-10', '2026-11-15', 'reservation_item_id', 1);

        $this->consultarEquipo($equipo, '2026-11-14', '2026-11-20')
            ->assertOk()
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.reasons.0.code', 'RESERVED')
            ->assertJsonPath('data.reasons.0.from', '2026-11-10')
            ->assertJsonPath('data.reasons.0.to', '2026-11-15');
    }

    public function test_ca083_tras_un_periodo_contiguo_la_consulta_muestra_el_equipo_disponible(): void
    {
        $equipo = Equipment::factory()->create();
        $this->app->make(AvailabilityService::class)->createBlock($equipo, '2026-11-10', '2026-11-15', 'reservation_item_id', 1);

        $this->consultarEquipo($equipo, '2026-11-16', '2026-11-20')
            ->assertOk()
            ->assertJsonPath('data.available', true);
    }
}