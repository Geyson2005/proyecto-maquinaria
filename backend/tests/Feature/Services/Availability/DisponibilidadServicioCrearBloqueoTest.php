<?php

namespace Tests\Feature\Services\Availability;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\BloqueoDisponibilidad;
use App\Models\Equipo;
use App\Services\Availability\ServicioDisponibilidad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractuaConEquipos;
use Tests\TestCase;

#[CoversClass(ServicioDisponibilidad::class)]
class DisponibilidadServicioCrearBloqueoTest extends TestCase
{
    use InteractuaConEquipos;
    use RefreshDatabase;

    private ServicioDisponibilidad $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-01');
        $this->servicio = $this->app->make(ServicioDisponibilidad::class);
    }

    private function asignar(Equipo $equipo, string $inicio, ?string $fin, int $origen = 1, ?ServicioDisponibilidad $servicio = null): BloqueoDisponibilidad
    {
        return ($servicio ?? $this->servicio)->crearBloqueo($equipo, $inicio, $fin, 'detalle_reserva_id', $origen);
    }

    private function assertConflicto(callable $accion, string $codigoDelMotivo = 'RESERVADO'): array
    {
        try {
            $accion();

            $this->fail('La asignación debía rechazarse.');
        } catch (ExcepcionReglaNegocio $e) {
            $datos = $e->render()->getData(true);

            $this->assertSame(409, $e->render()->getStatusCode());
            $this->assertSame('EQUIPO_NO_DISPONIBLE', $datos['codigo']);
            $this->assertSame($codigoDelMotivo, $datos['conflictos'][0]['codigo']);

            return $datos;
        }
    }

    public function test_ca081_un_solapamiento_parcial_se_rechaza_con_409_y_se_informa_el_conflicto(): void
    {
        $equipo = Equipo::factory()->create();
        $this->asignar($equipo, '2026-11-10', '2026-11-15');

        $datos = $this->assertConflicto(fn () => $this->asignar($equipo, '2026-11-14', '2026-11-20', 2));

        $this->assertSame('2026-11-10', $datos['conflictos'][0]['desde']);
        $this->assertSame('2026-11-15', $datos['conflictos'][0]['hasta']);
        $this->assertSame(1, BloqueoDisponibilidad::query()->where('equipo_id', $equipo->id)->count());
    }

    public function test_ca081_un_periodo_contenido_en_otro_o_que_lo_contiene_tambien_se_rechaza(): void
    {
        $equipo = Equipo::factory()->create();
        $this->asignar($equipo, '2026-11-10', '2026-11-20');

        $this->assertConflicto(fn () => $this->asignar($equipo, '2026-11-12', '2026-11-14', 2));
        $this->assertConflicto(fn () => $this->asignar($equipo, '2026-11-05', '2026-11-25', 3));

        $this->assertSame(1, BloqueoDisponibilidad::query()->count());
    }

    public function test_ca082_el_dia_limite_compartido_se_rechaza_porque_los_periodos_son_inclusivos(): void
    {
        $equipo = Equipo::factory()->create();
        $this->asignar($equipo, '2026-11-10', '2026-11-15');

        $this->assertConflicto(fn () => $this->asignar($equipo, '2026-11-15', '2026-11-20', 2));
        $this->assertConflicto(fn () => $this->asignar($equipo, '2026-11-05', '2026-11-10', 3));

        $this->assertSame(1, BloqueoDisponibilidad::query()->count());
    }

    public function test_ca083_los_periodos_contiguos_se_permiten_porque_no_hay_solapamiento(): void
    {
        $equipo = Equipo::factory()->create();

        $this->asignar($equipo, '2026-11-10', '2026-11-15');
        $this->asignar($equipo, '2026-11-16', '2026-11-20', 2);
        $this->asignar($equipo, '2026-11-05', '2026-11-09', 3);

        $this->assertSame(3, BloqueoDisponibilidad::query()->where('equipo_id', $equipo->id)->count());
    }

    public function test_ca083_los_periodos_de_un_solo_dia_siguen_las_mismas_reglas(): void
    {
        $equipo = Equipo::factory()->create();

        $this->asignar($equipo, '2026-11-15', '2026-11-15');
        $this->asignar($equipo, '2026-11-16', '2026-11-16', 2);
        $this->assertConflicto(fn () => $this->asignar($equipo, '2026-11-15', '2026-11-15', 3));

        $this->assertSame(2, BloqueoDisponibilidad::query()->count());
    }

    public function test_ca084_cinco_intentos_para_el_mismo_periodo_dejan_exactamente_una_asignacion(): void
    {
        $equipo = Equipo::factory()->create();
        $aceptados = 0;
        $rechazados = 0;

        foreach (range(1, 5) as $intento) {
            try {
                $this->asignar($equipo, '2026-11-10', '2026-11-15', $intento);
                $aceptados++;
            } catch (ExcepcionReglaNegocio) {
                $rechazados++;
            }
        }

        $this->assertSame([1, 4], [$aceptados, $rechazados]);
        $this->assertSame(1, BloqueoDisponibilidad::query()->where('equipo_id', $equipo->id)->count());
    }

    public function test_ca084_aunque_la_comprobacion_previa_falle_la_base_de_datos_rechaza_el_cruce_con_409(): void
    {
        $equipo = Equipo::factory()->create();
        $this->asignar($equipo, '2026-11-10', '2026-11-15');

        // Simula la condición de carrera: la comprobación previa no ve el bloqueo que otro proceso acaba de crear.
        $servicioCiego = new class extends ServicioDisponibilidad
        {
            protected function buscarConflictos(Equipo $equipos, string $inicio, ?string $fin): array
            {
                return [];
            }
        };

        $this->assertConflicto(fn () => $this->asignar($equipo, '2026-11-14', '2026-11-20', 2, $servicioCiego));

        $this->assertSame(1, BloqueoDisponibilidad::query()->where('equipo_id', $equipo->id)->count());
    }

    public function test_ca084_un_bloqueo_liberado_permite_volver_a_asignar_el_periodo(): void
    {
        $equipo = Equipo::factory()->create();
        $bloqueo = $this->asignar($equipo, '2026-11-10', '2026-11-15');

        $bloqueo->forceFill(['liberado_en' => now(), 'motivo_liberacion' => 'Reserva cancelada'])->save();

        $this->asignar($equipo, '2026-11-12', '2026-11-18', 2);

        $this->assertSame(1, BloqueoDisponibilidad::query()->activo()->where('equipo_id', $equipo->id)->count());
    }

    public function test_ca084_equipos_distintos_no_se_bloquean_entre_si(): void
    {
        $this->asignar(Equipo::factory()->create(), '2026-11-10', '2026-11-15');
        $this->asignar(Equipo::factory()->create(), '2026-11-10', '2026-11-15', 2);

        $this->assertDatabaseCount('bloqueos_disponibilidad', 2);
    }

    public function test_ca084_reservas_alquileres_y_mantenimientos_se_excluyen_entre_si(): void
    {
        $equipo = Equipo::factory()->create();
        $this->servicio->crearBloqueo($equipo, '2026-11-10', '2026-11-15', 'mantenimiento_id', 5);

        $this->assertConflicto(
            fn () => $this->servicio->crearBloqueo($equipo, '2026-11-12', '2026-11-14', 'detalle_reserva_id', 6),
            'MANTENIMIENTO',
        );
        $this->assertConflicto(
            fn () => $this->servicio->crearBloqueo($equipo, '2026-11-12', '2026-11-14', 'detalle_alquiler_id', 7),
            'MANTENIMIENTO',
        );
    }

    public static function equiposNoAptos(): array
    {
        return [
            'en mantenimiento' => ['mantenimiento', 'MANTENIMIENTO'],
            'dañado' => ['danado', 'DANADO'],
            'inactivo' => ['inactivo', 'INACTIVO'],
        ];
    }

    #[DataProvider('equiposNoAptos')]
    public function test_ca072_ca073_ca074_un_equipo_no_apto_no_puede_asignarse(string $estado, string $codigo): void
    {
        $equipo = Equipo::factory()->create(['estado' => $estado]);

        $this->assertConflicto(fn () => $this->asignar($equipo, '2026-11-20', '2026-11-25'), $codigo);

        $this->assertDatabaseCount('bloqueos_disponibilidad', 0);
    }

    public function test_rechaza_un_origen_de_bloqueo_desconocido(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->servicio->crearBloqueo(Equipo::factory()->create(), '2026-11-10', '2026-11-15', 'cliente_id', 1);
    }

    public function test_rechaza_una_fecha_final_anterior_a_la_inicial(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->servicio->crearBloqueo(Equipo::factory()->create(), '2026-11-15', '2026-11-10', 'detalle_reserva_id', 1);
    }

    public static function origenes(): array
    {
        return [
            'reserva' => ['detalle_reserva_id'],
            'alquiler' => ['detalle_alquiler_id'],
            'mantenimiento' => ['mantenimiento_id'],
        ];
    }

    #[DataProvider('origenes')]
    public function test_crea_el_bloqueo_con_el_origen_indicado_y_ningun_otro(string $columna): void
    {
        $equipo = Equipo::factory()->create();

        $bloqueo = $this->servicio->crearBloqueo($equipo, '2026-11-10', '2026-11-15', $columna, 42)->fresh();

        $this->assertSame(42, $bloqueo->{$columna});

        foreach (['detalle_reserva_id', 'detalle_alquiler_id', 'mantenimiento_id'] as $otra) {
            if ($otra !== $columna) {
                $this->assertNull($bloqueo->{$otra});
            }
        }
    }

    public function test_un_bloqueo_sin_fecha_de_fin_impide_cualquier_asignacion_posterior(): void
    {
        $equipo = Equipo::factory()->create();
        $this->servicio->crearBloqueo($equipo, '2026-11-10', null, 'mantenimiento_id', 5);

        $this->assertConflicto(fn () => $this->asignar($equipo, '2027-06-01', '2027-06-05'), 'MANTENIMIENTO');
        $this->asignar($equipo, '2026-11-01', '2026-11-09', 2);

        $this->assertSame(2, BloqueoDisponibilidad::query()->where('equipo_id', $equipo->id)->count());
    }
}
