<?php

namespace Tests\Feature\Services\Availability;

use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Services\Availability\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractsWithEquipment;
use Tests\TestCase;


#[CoversClass(AvailabilityService::class)]
class AvailabilityServiceConsultaTest extends TestCase
{
    use InteractsWithEquipment;
    use RefreshDatabase;

    private AvailabilityService $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-12');
        $this->servicio = $this->app->make(AvailabilityService::class);
    }

  
    private function consultar(string $inicio, string $fin, array $filtros = [], int $porPagina = 50)
    {
        return collect($this->servicio->query($inicio, $fin, $filtros, $porPagina)->items())
            ->keyBy(fn (array $resultado) => $resultado['equipment']['code']);
    }

    public function test_ca077_un_equipo_sin_compromisos_aparece_disponible_para_todo_el_periodo(): void
    {
        Equipment::factory()->create(['code' => 'EXC-001']);

        $resultado = $this->consultar('2026-11-10', '2026-11-15')['EXC-001'];

        $this->assertTrue($resultado['available']);
        $this->assertSame([], $resultado['reasons']);
    }

    public function test_ca077_los_bloqueos_liberados_contiguos_o_fuera_del_rango_no_afectan(): void
    {
        $equipo = Equipment::factory()->create(['code' => 'EXC-001']);
        $this->bloquear($equipo, '2026-11-01', '2026-11-09', 'reserva');
        $this->bloquear($equipo, '2026-11-16', '2026-11-20', 'reserva');
        $this->bloquear($equipo, '2026-11-12', '2026-11-14', 'alquiler', liberado: true);

        $this->assertTrue($this->consultar('2026-11-10', '2026-11-15')['EXC-001']['available']);
    }

    public function test_ca077_el_filtro_de_disponibles_devuelve_solo_los_equipos_aptos_en_el_rango(): void
    {
        Equipment::factory()->create(['code' => 'LIB-001']);
        $reservado = Equipment::factory()->create(['code' => 'RES-001']);
        $this->bloquear($reservado, '2026-11-12', '2026-11-14', 'reserva');
        Equipment::factory()->inactive()->create(['code' => 'INA-001']);
        Equipment::factory()->inMaintenance()->create(['code' => 'MAN-001']);

        $codigos = $this->consultar('2026-11-10', '2026-11-15', ['availability' => 'available'])->keys()->all();

        $this->assertSame(['LIB-001'], $codigos);
    }

    public function test_ca078_informa_reserva_alquiler_y_mantenimiento_con_su_propio_motivo_y_fechas(): void
    {
        $this->bloquear(Equipment::factory()->create(['code' => 'RES-001']), '2026-11-12', '2026-11-14', 'reserva');
        $this->bloquear(Equipment::factory()->create(['code' => 'ALQ-001']), '2026-11-11', '2026-11-13', 'alquiler');
        $this->bloquear(Equipment::factory()->create(['code' => 'TAL-001']), '2026-11-10', '2026-11-12', 'mantenimiento');

        $resultados = $this->consultar('2026-11-10', '2026-11-15');

        $this->assertSame(['RESERVED', 'Reservado', '2026-11-12', '2026-11-14'], array_values($resultados['RES-001']['reasons'][0]));
        $this->assertSame('RENTED', $resultados['ALQ-001']['reasons'][0]['code']);
        $this->assertSame('MAINTENANCE', $resultados['TAL-001']['reasons'][0]['code']);
        $this->assertSame('En mantenimiento', $resultados['TAL-001']['reasons'][0]['label']);
    }

    public function test_ca078_un_equipo_puede_tener_varios_motivos_a_la_vez(): void
    {
        $equipo = Equipment::factory()->inMaintenance()->create(['code' => 'EXC-001']);
        $this->bloquear($equipo, '2026-11-12', '2026-11-14', 'reserva');

        $codigos = collect($this->consultar('2026-11-10', '2026-11-15')['EXC-001']['reasons'])->pluck('code')->sort()->values()->all();

        $this->assertSame(['MAINTENANCE', 'RESERVED'], $codigos);
    }

    public function test_ca078_los_motivos_nunca_exponen_datos_de_clientes(): void
    {
        $this->bloquear(Equipment::factory()->create(['code' => 'EXC-001']), '2026-11-12', '2026-11-14', 'reserva');

        $motivo = $this->consultar('2026-11-10', '2026-11-15')['EXC-001']['reasons'][0];

        $this->assertSame(['code', 'label', 'from', 'to'], array_keys($motivo));
    }

    public function test_ca078_un_bloqueo_sin_fecha_de_fin_deja_al_equipo_no_disponible_en_periodos_lejanos(): void
    {
        $this->bloquear(Equipment::factory()->create(['code' => 'EXC-001']), '2026-11-05', null, 'mantenimiento');

        $resultado = $this->consultar('2027-06-01', '2027-06-05')['EXC-001'];

        $this->assertFalse($resultado['available']);
        $this->assertNull($resultado['reasons'][0]['to']);
    }

    public function test_ca078_el_filtro_de_no_disponibles_devuelve_solo_los_equipos_con_algun_motivo(): void
    {
        Equipment::factory()->create(['code' => 'LIB-001']);
        $this->bloquear(Equipment::factory()->create(['code' => 'RES-001']), '2026-11-12', '2026-11-14', 'reserva');
        Equipment::factory()->inactive()->create(['code' => 'INA-001']);

        $codigos = $this->consultar('2026-11-10', '2026-11-15', ['availability' => 'unavailable'])->keys()->sort()->values()->all();

        $this->assertSame(['INA-001', 'RES-001'], $codigos);
    }

    public function test_ca080_filtra_por_categoria_por_equipo_y_por_texto(): void
    {
        $excavadoras = EquipmentCategory::factory()->create();
        $andamios = EquipmentCategory::factory()->create();
        $e1 = Equipment::factory()->create(['code' => 'EXC-001', 'name' => 'Excavadora grande', 'category_id' => $excavadoras->id]);
        Equipment::factory()->create(['code' => 'EXC-002', 'name' => 'Excavadora chica', 'category_id' => $excavadoras->id]);
        Equipment::factory()->create(['code' => 'AND-001', 'name' => 'Andamio', 'category_id' => $andamios->id]);

        $this->assertSame(['AND-001'], $this->consultar('2026-11-10', '2026-11-15', ['category_id' => $andamios->id])->keys()->all());
        $this->assertSame(['EXC-001'], $this->consultar('2026-11-10', '2026-11-15', ['equipment_id' => $e1->id])->keys()->all());
        $this->assertSame(['EXC-002'], $this->consultar('2026-11-10', '2026-11-15', ['search' => '%chica%'])->keys()->all());
    }

    public function test_ca080_pagina_los_resultados(): void
    {
        Equipment::factory()->count(5)->create();

        $pagina = $this->servicio->query('2026-11-10', '2026-11-15', [], 2);

        $this->assertSame(5, $pagina->total());
        $this->assertCount(2, $pagina->items());
        $this->assertSame(3, $pagina->lastPage());
    }

    public function test_ca080_para_un_equipo_concreto_devuelve_su_resultado_del_periodo(): void
    {
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-11-12', '2026-11-14', 'reserva');

        $resultado = $this->servicio->forEquipment($equipo->load('category'), '2026-11-10', '2026-11-15');

        $this->assertSame($equipo->id, $resultado['equipment']['id']);
        $this->assertFalse($resultado['available']);
        $this->assertSame('RESERVED', $resultado['reasons'][0]['code']);
    }

    
    public static function estadoFisicoSegunElPeriodo(): array
    {
        $pasado = ['2026-10-01', '2026-10-05'];
        $conHoy = ['2026-11-10', '2026-11-15'];
        $futuro = ['2026-11-20', '2026-11-25'];
        $terminaHoy = ['2026-11-01', '2026-11-12'];

        return [
            'mantenimiento en periodo futuro' => ['maintenance', ...$futuro, 'MAINTENANCE'],
            'mantenimiento en periodo pasado' => ['maintenance', ...$pasado, null],
            'mantenimiento en periodo que termina hoy' => ['maintenance', ...$terminaHoy, 'MAINTENANCE'],
            'dañado en periodo futuro' => ['damaged', ...$futuro, 'DAMAGED'],
            'dañado en periodo pasado' => ['damaged', ...$pasado, null],
            'inactivo en periodo futuro' => ['inactive', ...$futuro, 'INACTIVE'],
            'inactivo en periodo pasado' => ['inactive', ...$pasado, 'INACTIVE'],
            'alquilado en periodo que incluye hoy' => ['rented', ...$conHoy, 'RENTED'],
            'alquilado en periodo futuro' => ['rented', ...$futuro, null],
            'alquilado en periodo pasado' => ['rented', ...$pasado, null],
            'disponible en cualquier periodo' => ['available', ...$conHoy, null],
        ];
    }

    #[DataProvider('estadoFisicoSegunElPeriodo')]
    public function test_ca072_ca073_ca074_el_estado_fisico_define_el_motivo_segun_el_periodo(string $estado, string $inicio, string $fin, ?string $motivo): void
    {
        $equipo = Equipment::factory()->create(['status' => $estado]);

        $codigos = collect($this->servicio->reasonsFor($equipo, $inicio, $fin))->pluck('code')->all();

        $this->assertSame($motivo === null ? [] : [$motivo], $codigos);
    }

    public function test_ca078_no_repite_el_motivo_cuando_el_bloqueo_ya_lo_informa(): void
    {
        $enMantenimiento = Equipment::factory()->inMaintenance()->create();
        $this->bloquear($enMantenimiento, '2026-11-10', '2026-11-15', 'mantenimiento');

        $alquilado = Equipment::factory()->rented()->create();
        $this->bloquear($alquilado, '2026-11-10', '2026-11-15', 'alquiler');

        $this->assertCount(1, $this->servicio->reasonsFor($enMantenimiento, '2026-11-10', '2026-11-15'));
        $this->assertCount(1, $this->servicio->reasonsFor($alquilado, '2026-11-10', '2026-11-15'));
    }
}