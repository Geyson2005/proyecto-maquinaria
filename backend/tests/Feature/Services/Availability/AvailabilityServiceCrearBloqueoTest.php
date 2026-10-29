<?php

namespace Tests\Feature\Services\Availability;

use App\Exceptions\BusinessRuleException;
use App\Models\AvailabilityBlock;
use App\Models\Equipment;
use App\Services\Availability\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractsWithEquipment;
use Tests\TestCase;


#[CoversClass(AvailabilityService::class)]
class AvailabilityServiceCrearBloqueoTest extends TestCase
{
    use InteractsWithEquipment;
    use RefreshDatabase;

    private AvailabilityService $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-01');
        $this->servicio = $this->app->make(AvailabilityService::class);
    }

    private function asignar(Equipment $equipo, string $inicio, ?string $fin, int $origen = 1, ?AvailabilityService $servicio = null): AvailabilityBlock
    {
        return ($servicio ?? $this->servicio)->createBlock($equipo, $inicio, $fin, 'reservation_item_id', $origen);
    }

    
    private function assertConflicto(callable $accion, string $codigoDelMotivo = 'RESERVED'): array
    {
        try {
            $accion();

            $this->fail('La asignación debía rechazarse.');
        } catch (BusinessRuleException $e) {
            $datos = $e->render()->getData(true);

            $this->assertSame(409, $e->render()->getStatusCode());
            $this->assertSame('EQUIPMENT_NOT_AVAILABLE', $datos['code']);
            $this->assertSame($codigoDelMotivo, $datos['conflicts'][0]['code']);

            return $datos;
        }
    }

    public function test_ca081_un_solapamiento_parcial_se_rechaza_con_409_y_se_informa_el_conflicto(): void
    {
        $equipo = Equipment::factory()->create();
        $this->asignar($equipo, '2026-11-10', '2026-11-15');

        $datos = $this->assertConflicto(fn () => $this->asignar($equipo, '2026-11-14', '2026-11-20', 2));

        $this->assertSame('2026-11-10', $datos['conflicts'][0]['from']);
        $this->assertSame('2026-11-15', $datos['conflicts'][0]['to']);
        $this->assertSame(1, AvailabilityBlock::query()->where('equipment_id', $equipo->id)->count());
    }

    public function test_ca081_un_periodo_contenido_en_otro_o_que_lo_contiene_tambien_se_rechaza(): void
    {
        $equipo = Equipment::factory()->create();
        $this->asignar($equipo, '2026-11-10', '2026-11-20');

        $this->assertConflicto(fn () => $this->asignar($equipo, '2026-11-12', '2026-11-14', 2));
        $this->assertConflicto(fn () => $this->asignar($equipo, '2026-11-05', '2026-11-25', 3));

        $this->assertSame(1, AvailabilityBlock::query()->count());
    }

    public function test_ca082_el_dia_limite_compartido_se_rechaza_porque_los_periodos_son_inclusivos(): void
    {
        $equipo = Equipment::factory()->create();
        $this->asignar($equipo, '2026-11-10', '2026-11-15');

        $this->assertConflicto(fn () => $this->asignar($equipo, '2026-11-15', '2026-11-20', 2));
        $this->assertConflicto(fn () => $this->asignar($equipo, '2026-11-05', '2026-11-10', 3));

        $this->assertSame(1, AvailabilityBlock::query()->count());
    }

    public function test_ca083_los_periodos_contiguos_se_permiten_porque_no_hay_solapamiento(): void
    {
        $equipo = Equipment::factory()->create();

        $this->asignar($equipo, '2026-11-10', '2026-11-15');
        $this->asignar($equipo, '2026-11-16', '2026-11-20', 2);
        $this->asignar($equipo, '2026-11-05', '2026-11-09', 3);

        $this->assertSame(3, AvailabilityBlock::query()->where('equipment_id', $equipo->id)->count());
    }

    public function test_ca083_los_periodos_de_un_solo_dia_siguen_las_mismas_reglas(): void
    {
        $equipo = Equipment::factory()->create();

        $this->asignar($equipo, '2026-11-15', '2026-11-15');
        $this->asignar($equipo, '2026-11-16', '2026-11-16', 2);
        $this->assertConflicto(fn () => $this->asignar($equipo, '2026-11-15', '2026-11-15', 3));

        $this->assertSame(2, AvailabilityBlock::query()->count());
    }

    public function test_ca084_cinco_intentos_para_el_mismo_periodo_dejan_exactamente_una_asignacion(): void
    {
        $equipo = Equipment::factory()->create();
        $aceptados = 0;
        $rechazados = 0;

        foreach (range(1, 5) as $intento) {
            try {
                $this->asignar($equipo, '2026-11-10', '2026-11-15', $intento);
                $aceptados++;
            } catch (BusinessRuleException) {
                $rechazados++;
            }
        }

        $this->assertSame([1, 4], [$aceptados, $rechazados]);
        $this->assertSame(1, AvailabilityBlock::query()->where('equipment_id', $equipo->id)->count());
    }

    public function test_ca084_aunque_la_comprobacion_previa_falle_la_base_de_datos_rechaza_el_cruce_con_409(): void
    {
        $equipo = Equipment::factory()->create();
        $this->asignar($equipo, '2026-11-10', '2026-11-15');

        // Simula la condición de carrera: la comprobación previa no ve el bloqueo que otro proceso acaba de crear.
        $servicioCiego = new class extends AvailabilityService
        {
            protected function findConflicts(Equipment $equipment, string $start, ?string $end): array
            {
                return [];
            }
        };

        $this->assertConflicto(fn () => $this->asignar($equipo, '2026-11-14', '2026-11-20', 2, $servicioCiego));

        $this->assertSame(1, AvailabilityBlock::query()->where('equipment_id', $equipo->id)->count());
    }

    public function test_ca084_un_bloqueo_liberado_permite_volver_a_asignar_el_periodo(): void
    {
        $equipo = Equipment::factory()->create();
        $bloqueo = $this->asignar($equipo, '2026-11-10', '2026-11-15');

        $bloqueo->forceFill(['released_at' => now(), 'released_reason' => 'Reserva cancelada'])->save();

        $this->asignar($equipo, '2026-11-12', '2026-11-18', 2);

        $this->assertSame(1, AvailabilityBlock::query()->active()->where('equipment_id', $equipo->id)->count());
    }

    public function test_ca084_equipos_distintos_no_se_bloquean_entre_si(): void
    {
        $this->asignar(Equipment::factory()->create(), '2026-11-10', '2026-11-15');
        $this->asignar(Equipment::factory()->create(), '2026-11-10', '2026-11-15', 2);

        $this->assertDatabaseCount('availability_blocks', 2);
    }

    public function test_ca084_reservas_alquileres_y_mantenimientos_se_excluyen_entre_si(): void
    {
        $equipo = Equipment::factory()->create();
        $this->servicio->createBlock($equipo, '2026-11-10', '2026-11-15', 'maintenance_id', 5);

        $this->assertConflicto(
            fn () => $this->servicio->createBlock($equipo, '2026-11-12', '2026-11-14', 'reservation_item_id', 6),
            'MAINTENANCE',
        );
        $this->assertConflicto(
            fn () => $this->servicio->createBlock($equipo, '2026-11-12', '2026-11-14', 'rental_item_id', 7),
            'MAINTENANCE',
        );
    }

    
    public static function equiposNoAptos(): array
    {
        return [
            'en mantenimiento' => ['maintenance', 'MAINTENANCE'],
            'dañado' => ['damaged', 'DAMAGED'],
            'inactivo' => ['inactive', 'INACTIVE'],
        ];
    }

    #[DataProvider('equiposNoAptos')]
    public function test_ca072_ca073_ca074_un_equipo_no_apto_no_puede_asignarse(string $estado, string $codigo): void
    {
        $equipo = Equipment::factory()->create(['status' => $estado]);

        $this->assertConflicto(fn () => $this->asignar($equipo, '2026-11-20', '2026-11-25'), $codigo);

        $this->assertDatabaseCount('availability_blocks', 0);
    }

    public function test_rechaza_un_origen_de_bloqueo_desconocido(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->servicio->createBlock(Equipment::factory()->create(), '2026-11-10', '2026-11-15', 'customer_id', 1);
    }

    public function test_rechaza_una_fecha_final_anterior_a_la_inicial(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->servicio->createBlock(Equipment::factory()->create(), '2026-11-15', '2026-11-10', 'reservation_item_id', 1);
    }

    
    public static function origenes(): array
    {
        return [
            'reserva' => ['reservation_item_id'],
            'alquiler' => ['rental_item_id'],
            'mantenimiento' => ['maintenance_id'],
        ];
    }

    #[DataProvider('origenes')]
    public function test_crea_el_bloqueo_con_el_origen_indicado_y_ningun_otro(string $columna): void
    {
        $equipo = Equipment::factory()->create();

        $bloqueo = $this->servicio->createBlock($equipo, '2026-11-10', '2026-11-15', $columna, 42)->fresh();

        $this->assertSame(42, $bloqueo->{$columna});

        foreach (['reservation_item_id', 'rental_item_id', 'maintenance_id'] as $otra) {
            if ($otra !== $columna) {
                $this->assertNull($bloqueo->{$otra});
            }
        }
    }

    public function test_un_bloqueo_sin_fecha_de_fin_impide_cualquier_asignacion_posterior(): void
    {
        $equipo = Equipment::factory()->create();
        $this->servicio->createBlock($equipo, '2026-11-10', null, 'maintenance_id', 5);

        $this->assertConflicto(fn () => $this->asignar($equipo, '2027-06-01', '2027-06-05'), 'MAINTENANCE');
        $this->asignar($equipo, '2026-11-01', '2026-11-09', 2);

        $this->assertSame(2, AvailabilityBlock::query()->where('equipment_id', $equipo->id)->count());
    }
}