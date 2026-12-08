<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\DisponibilidadController;
use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use App\Services\Availability\ServicioDisponibilidad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractuaConEquipos;
use Tests\TestCase;

#[CoversClass(DisponibilidadController::class)]
class DisponibilidadControllerTest extends TestCase
{
    use InteractuaConEquipos;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-01');
    }

    private function consultar(string $parametros)
    {
        return $this->actingAs($this->encargado())->getJson("/api/v1/disponibilidad?{$parametros}");
    }

    private function consultarEquipo(Equipo $equipo, string $inicio, string $fin)
    {
        return $this->actingAs($this->encargado())
            ->getJson("/api/v1/equipos/{$equipo->id}/disponibilidad?inicio={$inicio}&fin={$fin}");
    }

    public function test_ca077_un_equipo_sin_compromisos_aparece_disponible_para_todo_el_periodo(): void
    {
        Equipo::factory()->create(['codigo' => 'EXC-001', 'nombre' => 'Excavadora']);

        $this->consultar('inicio=2026-11-10&fin=2026-11-15')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.disponible', true)
            ->assertJsonPath('data.0.motivos', [])
            ->assertJsonPath('data.0.equipos.codigo', 'EXC-001');
    }

    public function test_ca077_los_bloqueos_liberados_contiguos_o_fuera_del_rango_no_afectan(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-01', '2026-11-09', 'reserva');
        $this->bloquear($equipo, '2026-11-16', '2026-11-20', 'reserva');
        $this->bloquear($equipo, '2026-11-12', '2026-11-14', 'alquiler', liberado: true);

        $this->consultar('inicio=2026-11-10&fin=2026-11-15')
            ->assertOk()
            ->assertJsonPath('data.0.disponible', true)
            ->assertJsonPath('data.0.motivos', []);
    }

    public function test_ca077_el_filtro_de_disponibles_devuelve_solo_los_equipos_aptos_en_el_rango(): void
    {
        $libre = Equipo::factory()->create(['codigo' => 'LIB-001']);
        $reservado = Equipo::factory()->create(['codigo' => 'RES-001']);
        $this->bloquear($reservado, '2026-11-12', '2026-11-14', 'reserva');
        Equipo::factory()->inactivo()->create(['codigo' => 'INA-001']);
        Equipo::factory()->enMantenimiento()->create(['codigo' => 'MAN-001']);

        $respuesta = $this->consultar('inicio=2026-11-10&fin=2026-11-15&disponibilidad=disponible')->assertOk();

        $this->assertSame([$libre->codigo], array_column(array_column($respuesta->json('data'), 'equipos'), 'codigo'));
    }

    public function test_ca078_una_reserva_que_se_cruza_hace_al_equipo_no_disponible_con_motivo_y_fechas(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-12', '2026-11-14', 'reserva');

        $this->consultar('inicio=2026-11-10&fin=2026-11-15')
            ->assertOk()
            ->assertJsonPath('data.0.disponible', false)
            ->assertJsonPath('data.0.motivos.0.codigo', 'RESERVADO')
            ->assertJsonPath('data.0.motivos.0.etiqueta', 'Reservado')
            ->assertJsonPath('data.0.motivos.0.desde', '2026-11-12')
            ->assertJsonPath('data.0.motivos.0.hasta', '2026-11-14');
    }

    public function test_ca078_un_alquiler_y_un_mantenimiento_se_informan_con_su_propio_motivo(): void
    {
        $this->bloquear(Equipo::factory()->create(['codigo' => 'ALQ-001']), '2026-11-12', '2026-11-14', 'alquiler');
        $this->bloquear(Equipo::factory()->create(['codigo' => 'TAL-001']), '2026-11-11', '2026-11-13', 'mantenimiento');

        $respuesta = $this->consultar('inicio=2026-11-10&fin=2026-11-15')->assertOk();

        $motivos = [];
        foreach ($respuesta->json('data') as $resultado) {
            $motivos[$resultado['equipos']['codigo']] = [$resultado['motivos'][0]['codigo'], $resultado['motivos'][0]['etiqueta']];
        }

        $this->assertSame(['ALQUILADO', 'Alquilado'], $motivos['ALQ-001']);
        $this->assertSame(['MANTENIMIENTO', 'En mantenimiento'], $motivos['TAL-001']);
    }

    public function test_ca078_un_equipo_puede_tener_varios_motivos_a_la_vez(): void
    {
        $equipo = Equipo::factory()->enMantenimiento()->create();
        $this->bloquear($equipo, '2026-11-12', '2026-11-14', 'reserva');

        $respuesta = $this->consultar('inicio=2026-11-10&fin=2026-11-15')->assertOk();

        $codigos = collect($respuesta->json('data.0.motivos'))->pluck('codigo')->sort()->values()->all();

        $this->assertSame(['MANTENIMIENTO', 'RESERVADO'], $codigos);
    }

    public function test_ca078_los_motivos_nunca_exponen_datos_de_clientes_ni_de_otros_registros(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-12', '2026-11-14', 'reserva');

        $respuesta = $this->consultar('inicio=2026-11-10&fin=2026-11-15')->assertOk();

        $this->assertSame(['codigo', 'etiqueta', 'desde', 'hasta'], array_keys($respuesta->json('data.0.motivos.0')));
        $this->assertStringNotContainsString('cliente', strtolower((string) $respuesta->getContent()));
    }

    public function test_ca078_un_bloqueo_sin_fecha_de_fin_deja_el_equipo_no_disponible_en_periodos_lejanos(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-05', null, 'mantenimiento');

        $this->consultar('inicio=2027-06-01&fin=2027-06-05')
            ->assertOk()
            ->assertJsonPath('data.0.disponible', false)
            ->assertJsonPath('data.0.motivos.0.codigo', 'MANTENIMIENTO')
            ->assertJsonPath('data.0.motivos.0.hasta', null);
    }

    public function test_ca078_el_filtro_de_no_disponibles_devuelve_solo_los_equipos_con_algun_motivo(): void
    {
        Equipo::factory()->create(['codigo' => 'LIB-001']);
        $reservado = Equipo::factory()->create(['codigo' => 'RES-001']);
        $this->bloquear($reservado, '2026-11-12', '2026-11-14', 'reserva');
        Equipo::factory()->inactivo()->create(['codigo' => 'INA-001']);

        $respuesta = $this->consultar('inicio=2026-11-10&fin=2026-11-15&disponibilidad=indisponible')->assertOk();

        $codigos = array_column(array_column($respuesta->json('data'), 'equipos'), 'codigo');
        sort($codigos);

        $this->assertSame(['INA-001', 'RES-001'], $codigos);
    }

    public static function rangosInvalidos(): array
    {
        return [
            'fecha final anterior a la inicial' => ['inicio=2026-11-15&fin=2026-11-10', 'fin'],
            'falta la fecha inicial' => ['fin=2026-11-10', 'inicio'],
            'falta la fecha final' => ['inicio=2026-11-10', 'fin'],
            'formato de fecha inválido' => ['inicio=10/11/2026&fin=15/11/2026', 'inicio'],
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
        config(['maquinaria.maximo_dias_rango_disponibilidad' => 30]);

        $this->consultar('inicio=2026-11-01&fin=2026-12-01')
            ->assertStatus(422)
            ->assertJsonPath('errors.fin.0', 'El rango de fechas no puede superar los 30 días.');

        $this->consultar('inicio=2026-11-01&fin=2026-11-30')->assertOk();
    }

    public function test_ca080_se_filtra_por_categoria_por_equipo_y_por_texto(): void
    {
        $excavadoras = CategoriaEquipo::factory()->create();
        $andamios = CategoriaEquipo::factory()->create();
        $e1 = Equipo::factory()->create(['codigo' => 'EXC-001', 'nombre' => 'Excavadora grande', 'categoria_id' => $excavadoras->id]);
        Equipo::factory()->create(['codigo' => 'EXC-002', 'nombre' => 'Excavadora chica', 'categoria_id' => $excavadoras->id]);
        $a1 = Equipo::factory()->create(['codigo' => 'AND-001', 'nombre' => 'Andamio', 'categoria_id' => $andamios->id]);

        $rango = 'inicio=2026-11-10&fin=2026-11-15';

        $this->consultar("{$rango}&categoria_id={$andamios->id}")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.equipos.codigo', 'AND-001');

        $this->consultar("{$rango}&equipo_id={$e1->id}")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.equipos.codigo', 'EXC-001');

        $this->consultar("{$rango}&busqueda=chica")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.equipos.codigo', 'EXC-002');

        $this->consultar("{$rango}&categoria_id={$excavadoras->id}&equipo_id={$a1->id}")
            ->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_ca080_los_resultados_se_devuelven_paginados(): void
    {
        Equipo::factory()->count(5)->create();

        $this->consultar('inicio=2026-11-10&fin=2026-11-15&per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 5);
    }

    public function test_ca080_los_filtros_invalidos_se_rechazan(): void
    {
        $rango = 'inicio=2026-11-10&fin=2026-11-15';

        $this->consultar("{$rango}&categoria_id=99999")->assertStatus(422)->assertJsonValidationErrors(['categoria_id']);
        $this->consultar("{$rango}&equipo_id=99999")->assertStatus(422)->assertJsonValidationErrors(['equipo_id']);
        $this->consultar("{$rango}&disponibilidad=quizas")->assertStatus(422)->assertJsonValidationErrors(['disponibilidad']);
        $this->consultar("{$rango}&per_page=101")->assertStatus(422)->assertJsonValidationErrors(['per_page']);
    }

    public function test_ca080_la_consulta_de_un_equipo_concreto_devuelve_su_resultado_para_el_periodo(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-12', '2026-11-14', 'reserva');

        $this->actingAs($this->tecnico())
            ->getJson("/api/v1/equipos/{$equipo->id}/disponibilidad?inicio=2026-11-10&fin=2026-11-15")
            ->assertOk()
            ->assertJsonPath('data.equipos.id', $equipo->id)
            ->assertJsonPath('data.disponible', false)
            ->assertJsonPath('data.motivos.0.codigo', 'RESERVADO');

        $this->actingAs($this->tecnico())
            ->getJson("/api/v1/equipos/{$equipo->id}/disponibilidad?inicio=2026-11-10")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['fin']);
    }

    public function test_ca080_los_roles_internos_consultan_y_el_asistente_no(): void
    {
        foreach ([$this->administrador(), $this->encargado(), $this->tecnico()] as $usuario) {
            $this->actingAs($usuario)->getJson('/api/v1/disponibilidad?inicio=2026-11-10&fin=2026-11-15')->assertOk();
        }

        $this->actingAs($this->asistente())
            ->getJson('/api/v1/disponibilidad?inicio=2026-11-10&fin=2026-11-15')
            ->assertForbidden();
    }

    public function test_ca072_un_equipo_en_mantenimiento_no_esta_disponible_con_el_motivo_en_mantenimiento(): void
    {
        $this->consultarEquipo(Equipo::factory()->enMantenimiento()->create(), '2026-11-20', '2026-11-25')
            ->assertOk()
            ->assertJsonPath('data.disponible', false)
            ->assertJsonPath('data.motivos.0.codigo', 'MANTENIMIENTO')
            ->assertJsonPath('data.motivos.0.etiqueta', 'En mantenimiento');
    }

    public function test_ca072_un_periodo_ya_terminado_no_se_ve_afectado_por_el_mantenimiento_actual(): void
    {
        $this->consultarEquipo(Equipo::factory()->enMantenimiento()->create(), '2026-10-01', '2026-10-05')
            ->assertOk()
            ->assertJsonPath('data.disponible', true)
            ->assertJsonPath('data.motivos', []);
    }

    public function test_ca073_un_equipo_danado_no_esta_disponible_con_el_motivo_danado(): void
    {
        $this->consultarEquipo(Equipo::factory()->danado()->create(), '2026-11-20', '2026-11-25')
            ->assertOk()
            ->assertJsonPath('data.disponible', false)
            ->assertJsonPath('data.motivos.0.codigo', 'DANADO')
            ->assertJsonPath('data.motivos.0.etiqueta', 'Dañado');
    }

    public function test_ca073_un_periodo_ya_terminado_no_se_ve_afectado_por_el_estado_danado_actual(): void
    {
        $this->consultarEquipo(Equipo::factory()->danado()->create(), '2026-10-01', '2026-10-05')
            ->assertOk()
            ->assertJsonPath('data.disponible', true);
    }

    public function test_ca074_un_equipo_inactivo_no_esta_disponible_con_el_motivo_inactivo(): void
    {
        $this->consultarEquipo(Equipo::factory()->inactivo()->create(), '2026-11-20', '2026-11-25')
            ->assertOk()
            ->assertJsonPath('data.disponible', false)
            ->assertJsonPath('data.motivos.0.codigo', 'INACTIVO')
            ->assertJsonPath('data.motivos.0.etiqueta', 'Inactivo');
    }

    public function test_ca074_un_equipo_inactivo_no_esta_disponible_en_ningun_periodo_ni_siquiera_pasado(): void
    {
        $this->consultarEquipo(Equipo::factory()->inactivo()->create(), '2026-10-01', '2026-10-05')
            ->assertOk()
            ->assertJsonPath('data.disponible', false)
            ->assertJsonPath('data.motivos.0.codigo', 'INACTIVO');
    }

    public function test_ca081_el_conflicto_de_solapamiento_tambien_se_informa_en_la_consulta(): void
    {
        $equipo = Equipo::factory()->create();
        $this->app->make(ServicioDisponibilidad::class)->crearBloqueo($equipo, '2026-11-10', '2026-11-15', 'detalle_reserva_id', 1);

        $this->consultarEquipo($equipo, '2026-11-14', '2026-11-20')
            ->assertOk()
            ->assertJsonPath('data.disponible', false)
            ->assertJsonPath('data.motivos.0.codigo', 'RESERVADO')
            ->assertJsonPath('data.motivos.0.desde', '2026-11-10')
            ->assertJsonPath('data.motivos.0.hasta', '2026-11-15');
    }

    public function test_ca083_tras_un_periodo_contiguo_la_consulta_muestra_el_equipo_disponible(): void
    {
        $equipo = Equipo::factory()->create();
        $this->app->make(ServicioDisponibilidad::class)->crearBloqueo($equipo, '2026-11-10', '2026-11-15', 'detalle_reserva_id', 1);

        $this->consultarEquipo($equipo, '2026-11-16', '2026-11-20')
            ->assertOk()
            ->assertJsonPath('data.disponible', true);
    }
}
