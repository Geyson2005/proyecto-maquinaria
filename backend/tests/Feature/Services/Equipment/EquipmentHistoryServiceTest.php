<?php

namespace Tests\Feature\Services\Equipment;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use App\Models\EquipmentStatusHistory;
use App\Services\Equipment\EquipmentHistoryService;
use App\Services\Equipment\EquipmentService;
use App\Services\Equipment\EquipmentStateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractsWithEquipment;
use Tests\TestCase;


#[CoversClass(EquipmentHistoryService::class)]
class EquipmentHistoryServiceTest extends TestCase
{
    use InteractsWithEquipment;
    use RefreshDatabase;

    private EquipmentHistoryService $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        config(['maquinaria.timezone' => 'America/Lima']);
        $this->servicio = $this->app->make(EquipmentHistoryService::class);
    }

    
    private function equipoConMovimientos(): Equipment
    {
        $admin = $this->admin();

        $this->fijarHoy('2026-11-05');
        $equipo = $this->app->make(EquipmentService::class)->create($this->datosEquipo(), $admin);
        $estados = $this->app->make(EquipmentStateService::class);

        $this->fijarHoy('2026-11-10');
        $estados->transition($equipo, EquipmentStatus::Maintenance, 'Cambio de aceite', $admin);

        $this->fijarHoy('2026-11-12');
        $estados->transition($equipo, EquipmentStatus::Available, null, $admin);

        $this->fijarHoy('2026-11-15');
        $estados->transition($equipo, EquipmentStatus::Inactive, 'Baja del inventario', $admin);

        return $equipo;
    }

    public function test_ca087_ordena_los_movimientos_del_mas_reciente_al_mas_antiguo(): void
    {
        $equipo = $this->equipoConMovimientos();

        $destinos = collect($this->servicio->paginate($equipo, [], 15)->items())
            ->map(fn (EquipmentStatusHistory $h) => $h->to_status->value)
            ->all();

        $this->assertSame(['inactive', 'available', 'maintenance', 'available'], $destinos);
    }

    public function test_ca087_pagina_los_resultados(): void
    {
        $equipo = $this->equipoConMovimientos();

        $pagina = $this->servicio->paginate($equipo, [], 2);

        $this->assertSame(4, $pagina->total());
        $this->assertSame(2, $pagina->lastPage());
        $this->assertCount(2, $pagina->items());
    }

    public function test_ca087_solo_incluye_los_movimientos_del_equipo_consultado(): void
    {
        $equipo = $this->equipoConMovimientos();
        $otro = Equipment::factory()->create();

        $this->assertSame(4, $this->servicio->paginate($equipo, [], 15)->total());
        $this->assertSame(0, $this->servicio->paginate($otro, [], 15)->total());
    }

    public function test_ca088_un_equipo_sin_movimientos_devuelve_una_lista_vacia(): void
    {
        $pagina = $this->servicio->paginate(Equipment::factory()->create(), [], 15);

        $this->assertSame(0, $pagina->total());
        $this->assertSame([], $pagina->items());
    }

    public function test_ca090_el_filtro_por_tipo_de_cambio_de_estado_incluye_todos_los_movimientos(): void
    {
        $equipo = $this->equipoConMovimientos();

        $this->assertSame(4, $this->servicio->paginate($equipo, ['type' => 'status_change'], 15)->total());
    }

    
    public static function tiposSinMovimientos(): array
    {
        return [
            'reserva' => ['reservation'],
            'alquiler' => ['rental'],
            'devolución' => ['return'],
            'mantenimiento' => ['maintenance'],
        ];
    }

    #[DataProvider('tiposSinMovimientos')]
    public function test_ca090_los_tipos_que_aun_no_existen_devuelven_una_lista_vacia(string $tipo): void
    {
        $equipo = $this->equipoConMovimientos();

        $this->assertSame(0, $this->servicio->paginate($equipo, ['type' => $tipo], 15)->total());
    }

    public function test_ca090_los_filtros_de_fecha_usan_la_zona_horaria_del_negocio(): void
    {
        $equipo = Equipment::factory()->create();

        
        $this->travelTo(Carbon::parse('2026-11-13 03:00:00', 'UTC'));
        EquipmentStatusHistory::create([
            'equipment_id' => $equipo->id,
            'to_status' => 'available',
            'changed_by' => $equipo->created_by,
        ]);

        $deLima12 = $this->servicio->paginate($equipo, ['from' => '2026-11-12', 'to' => '2026-11-12'], 15);
        $deLima13 = $this->servicio->paginate($equipo, ['from' => '2026-11-13', 'to' => '2026-11-13'], 15);

        $this->assertSame(1, $deLima12->total());
        $this->assertSame(0, $deLima13->total());
    }

    public function test_ca090_el_rango_de_fechas_solo_muestra_los_movimientos_de_esos_dias(): void
    {
        $equipo = $this->equipoConMovimientos();

        $this->assertSame(1, $this->servicio->paginate($equipo, ['from' => '2026-11-10', 'to' => '2026-11-10'], 15)->total());
        $this->assertSame(2, $this->servicio->paginate($equipo, ['from' => '2026-11-10', 'to' => '2026-11-12'], 15)->total());
        $this->assertSame(1, $this->servicio->paginate($equipo, ['from' => '2026-11-13'], 15)->total());
        $this->assertSame(1, $this->servicio->paginate($equipo, ['to' => '2026-11-07'], 15)->total());
    }

    public function test_ca089_un_equipo_inactivo_conserva_su_historial_completo(): void
    {
        $equipo = $this->equipoConMovimientos();

        $this->assertSame('inactive', $equipo->fresh()->status->value);
        $this->assertSame(4, $this->servicio->paginate($equipo, [], 15)->total());
    }

    public function test_ca087_carga_el_usuario_que_hizo_el_cambio_sin_consultas_adicionales(): void
    {
        $equipo = $this->equipoConMovimientos();

        foreach ($this->servicio->paginate($equipo, [], 15)->items() as $movimiento) {
            $this->assertTrue($movimiento->relationLoaded('changer'));
        }
    }
}