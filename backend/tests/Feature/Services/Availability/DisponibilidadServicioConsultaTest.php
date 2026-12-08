<?php

namespace Tests\Feature\Services\Availability;

use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use App\Services\Availability\ServicioDisponibilidad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractuaConEquipos;
use Tests\TestCase;

#[CoversClass(ServicioDisponibilidad::class)]
class DisponibilidadServicioConsultaTest extends TestCase
{
    use InteractuaConEquipos;
    use RefreshDatabase;

    private ServicioDisponibilidad $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-12');
        $this->servicio = $this->app->make(ServicioDisponibilidad::class);
    }

    private function consultar(string $inicio, string $fin, array $filtros = [], int $porPagina = 50)
    {
        return collect($this->servicio->consultar($inicio, $fin, $filtros, $porPagina)->items())
            ->keyBy(fn (array $resultado) => $resultado['equipos']['codigo']);
    }

    public function test_ca077_un_equipo_sin_compromisos_aparece_disponible_para_todo_el_periodo(): void
    {
        Equipo::factory()->create(['codigo' => 'EXC-001']);

        $resultado = $this->consultar('2026-11-10', '2026-11-15')['EXC-001'];

        $this->assertTrue($resultado['disponible']);
        $this->assertSame([], $resultado['motivos']);
    }

    public function test_ca077_los_bloqueos_liberados_contiguos_o_fuera_del_rango_no_afectan(): void
    {
        $equipo = Equipo::factory()->create(['codigo' => 'EXC-001']);
        $this->bloquear($equipo, '2026-11-01', '2026-11-09', 'reserva');
        $this->bloquear($equipo, '2026-11-16', '2026-11-20', 'reserva');
        $this->bloquear($equipo, '2026-11-12', '2026-11-14', 'alquiler', liberado: true);

        $this->assertTrue($this->consultar('2026-11-10', '2026-11-15')['EXC-001']['disponible']);
    }

    public function test_ca077_el_filtro_de_disponibles_devuelve_solo_los_equipos_aptos_en_el_rango(): void
    {
        Equipo::factory()->create(['codigo' => 'LIB-001']);
        $reservado = Equipo::factory()->create(['codigo' => 'RES-001']);
        $this->bloquear($reservado, '2026-11-12', '2026-11-14', 'reserva');
        Equipo::factory()->inactivo()->create(['codigo' => 'INA-001']);
        Equipo::factory()->enMantenimiento()->create(['codigo' => 'MAN-001']);

        $codigos = $this->consultar('2026-11-10', '2026-11-15', ['disponibilidad' => 'disponible'])->keys()->all();

        $this->assertSame(['LIB-001'], $codigos);
    }

    public function test_ca078_informa_reserva_alquiler_y_mantenimiento_con_su_propio_motivo_y_fechas(): void
    {
        $this->bloquear(Equipo::factory()->create(['codigo' => 'RES-001']), '2026-11-12', '2026-11-14', 'reserva');
        $this->bloquear(Equipo::factory()->create(['codigo' => 'ALQ-001']), '2026-11-11', '2026-11-13', 'alquiler');
        $this->bloquear(Equipo::factory()->create(['codigo' => 'TAL-001']), '2026-11-10', '2026-11-12', 'mantenimiento');

        $resultados = $this->consultar('2026-11-10', '2026-11-15');

        $this->assertSame(['RESERVADO', 'Reservado', '2026-11-12', '2026-11-14'], array_values($resultados['RES-001']['motivos'][0]));
        $this->assertSame('ALQUILADO', $resultados['ALQ-001']['motivos'][0]['codigo']);
        $this->assertSame('MANTENIMIENTO', $resultados['TAL-001']['motivos'][0]['codigo']);
        $this->assertSame('En mantenimiento', $resultados['TAL-001']['motivos'][0]['etiqueta']);
    }

    public function test_ca078_un_equipo_puede_tener_varios_motivos_a_la_vez(): void
    {
        $equipo = Equipo::factory()->enMantenimiento()->create(['codigo' => 'EXC-001']);
        $this->bloquear($equipo, '2026-11-12', '2026-11-14', 'reserva');

        $codigos = collect($this->consultar('2026-11-10', '2026-11-15')['EXC-001']['motivos'])->pluck('codigo')->sort()->values()->all();

        $this->assertSame(['MANTENIMIENTO', 'RESERVADO'], $codigos);
    }

    public function test_ca078_los_motivos_nunca_exponen_datos_de_clientes(): void
    {
        $this->bloquear(Equipo::factory()->create(['codigo' => 'EXC-001']), '2026-11-12', '2026-11-14', 'reserva');

        $motivo = $this->consultar('2026-11-10', '2026-11-15')['EXC-001']['motivos'][0];

        $this->assertSame(['codigo', 'etiqueta', 'desde', 'hasta'], array_keys($motivo));
    }

    public function test_ca078_un_bloqueo_sin_fecha_de_fin_deja_al_equipo_no_disponible_en_periodos_lejanos(): void
    {
        $this->bloquear(Equipo::factory()->create(['codigo' => 'EXC-001']), '2026-11-05', null, 'mantenimiento');

        $resultado = $this->consultar('2027-06-01', '2027-06-05')['EXC-001'];

        $this->assertFalse($resultado['disponible']);
        $this->assertNull($resultado['motivos'][0]['hasta']);
    }

    public function test_ca078_el_filtro_de_no_disponibles_devuelve_solo_los_equipos_con_algun_motivo(): void
    {
        Equipo::factory()->create(['codigo' => 'LIB-001']);
        $this->bloquear(Equipo::factory()->create(['codigo' => 'RES-001']), '2026-11-12', '2026-11-14', 'reserva');
        Equipo::factory()->inactivo()->create(['codigo' => 'INA-001']);

        $codigos = $this->consultar('2026-11-10', '2026-11-15', ['disponibilidad' => 'indisponible'])->keys()->sort()->values()->all();

        $this->assertSame(['INA-001', 'RES-001'], $codigos);
    }

    public function test_ca080_filtra_por_categoria_por_equipo_y_por_texto(): void
    {
        $excavadoras = CategoriaEquipo::factory()->create();
        $andamios = CategoriaEquipo::factory()->create();
        $e1 = Equipo::factory()->create(['codigo' => 'EXC-001', 'nombre' => 'Excavadora grande', 'categoria_id' => $excavadoras->id]);
        Equipo::factory()->create(['codigo' => 'EXC-002', 'nombre' => 'Excavadora chica', 'categoria_id' => $excavadoras->id]);
        Equipo::factory()->create(['codigo' => 'AND-001', 'nombre' => 'Andamio', 'categoria_id' => $andamios->id]);

        $this->assertSame(['AND-001'], $this->consultar('2026-11-10', '2026-11-15', ['categoria_id' => $andamios->id])->keys()->all());
        $this->assertSame(['EXC-001'], $this->consultar('2026-11-10', '2026-11-15', ['equipo_id' => $e1->id])->keys()->all());
        $this->assertSame(['EXC-002'], $this->consultar('2026-11-10', '2026-11-15', ['busqueda' => '%chica%'])->keys()->all());
    }

    public function test_ca080_pagina_los_resultados(): void
    {
        Equipo::factory()->count(5)->create();

        $pagina = $this->servicio->consultar('2026-11-10', '2026-11-15', [], 2);

        $this->assertSame(5, $pagina->total());
        $this->assertCount(2, $pagina->items());
        $this->assertSame(3, $pagina->lastPage());
    }

    public function test_ca080_para_un_equipo_concreto_devuelve_su_resultado_del_periodo(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-12', '2026-11-14', 'reserva');

        $resultado = $this->servicio->paraEquipo($equipo->load('categoria'), '2026-11-10', '2026-11-15');

        $this->assertSame($equipo->id, $resultado['equipos']['id']);
        $this->assertFalse($resultado['disponible']);
        $this->assertSame('RESERVADO', $resultado['motivos'][0]['codigo']);
    }

    public static function estadoFisicoSegunElPeriodo(): array
    {
        $pasado = ['2026-10-01', '2026-10-05'];
        $conHoy = ['2026-11-10', '2026-11-15'];
        $futuro = ['2026-11-20', '2026-11-25'];
        $terminaHoy = ['2026-11-01', '2026-11-12'];

        return [
            'mantenimiento en periodo futuro' => ['mantenimiento', ...$futuro, 'MANTENIMIENTO'],
            'mantenimiento en periodo pasado' => ['mantenimiento', ...$pasado, null],
            'mantenimiento en periodo que termina hoy' => ['mantenimiento', ...$terminaHoy, 'MANTENIMIENTO'],
            'dañado en periodo futuro' => ['danado', ...$futuro, 'DANADO'],
            'dañado en periodo pasado' => ['danado', ...$pasado, null],
            'inactivo en periodo futuro' => ['inactivo', ...$futuro, 'INACTIVO'],
            'inactivo en periodo pasado' => ['inactivo', ...$pasado, 'INACTIVO'],
            'alquilado en periodo que incluye hoy' => ['alquilado', ...$conHoy, 'ALQUILADO'],
            'alquilado en periodo futuro' => ['alquilado', ...$futuro, null],
            'alquilado en periodo pasado' => ['alquilado', ...$pasado, null],
            'disponible en cualquier periodo' => ['disponible', ...$conHoy, null],
        ];
    }

    #[DataProvider('estadoFisicoSegunElPeriodo')]
    public function test_ca072_ca073_ca074_el_estado_fisico_define_el_motivo_segun_el_periodo(string $estado, string $inicio, string $fin, ?string $motivo): void
    {
        $equipo = Equipo::factory()->create(['estado' => $estado]);

        $codigos = collect($this->servicio->motivosPara($equipo, $inicio, $fin))->pluck('codigo')->all();

        $this->assertSame($motivo === null ? [] : [$motivo], $codigos);
    }

    public function test_ca078_no_repite_el_motivo_cuando_el_bloqueo_ya_lo_informa(): void
    {
        $enMantenimiento = Equipo::factory()->enMantenimiento()->create();
        $this->bloquear($enMantenimiento, '2026-11-10', '2026-11-15', 'mantenimiento');

        $alquilado = Equipo::factory()->alquilado()->create();
        $this->bloquear($alquilado, '2026-11-10', '2026-11-15', 'alquiler');

        $this->assertCount(1, $this->servicio->motivosPara($enMantenimiento, '2026-11-10', '2026-11-15'));
        $this->assertCount(1, $this->servicio->motivosPara($alquilado, '2026-11-10', '2026-11-15'));
    }
}
