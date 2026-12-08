<?php

namespace Tests\Feature\Services\Rentals;

use App\Enums\EstadoSeguimiento;
use App\Models\Alquiler;
use App\Services\Rentals\ServicioSeguimientoAlquiler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractuaConAlquileres;
use Tests\TestCase;

#[CoversClass(ServicioSeguimientoAlquiler::class)]
class AlquilerSeguimientoServicioTest extends TestCase
{
    use InteractuaConAlquileres;
    use RefreshDatabase;

    private ServicioSeguimientoAlquiler $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        config(['maquinaria.alquileres.dias_proximo_vencimiento' => 2]);
        $this->fijarHoy('2026-12-10');
        $this->servicio = $this->app->make(ServicioSeguimientoAlquiler::class);
    }

    private function crear(string $estado, string $prevista, ?string $codigo = null): Alquiler
    {
        $fabrica = Alquiler::factory()->entreFechas('2026-11-01', $prevista);

        $fabrica = match ($estado) {
            'activo' => $fabrica->activo(),
            'finalizado' => $fabrica->finalizado(),
            'cancelado' => $fabrica->cancelado(),
            default => $fabrica,
        };

        return $fabrica->create($codigo === null ? [] : ['codigo' => $codigo]);
    }

    public static function casos(): array
    {
        return [
            'pendiente aunque la fecha ya pasó' => ['pendiente', '2026-12-01', EstadoSeguimiento::Pendiente],
            'activo con fecha lejana' => ['activo', '2026-12-20', EstadoSeguimiento::Activo],
            'activo a 3 días con umbral 2' => ['activo', '2026-12-13', EstadoSeguimiento::Activo],
            'activo a 2 días con umbral 2' => ['activo', '2026-12-12', EstadoSeguimiento::ProximoVencer],
            'activo que vence hoy' => ['activo', '2026-12-10', EstadoSeguimiento::ProximoVencer],
            'activo que venció ayer' => ['activo', '2026-12-09', EstadoSeguimiento::Atrasado],
            'finalizado nunca vence' => ['finalizado', '2026-12-01', EstadoSeguimiento::Finalizado],
            'cancelado nunca vence' => ['cancelado', '2026-12-01', EstadoSeguimiento::Cancelado],
        ];
    }

    #[DataProvider('casos')]
    public function test_ca137_ca138_ca140_ca141_calcula_el_estado_de_seguimiento(string $estado, string $prevista, EstadoSeguimiento $esperado): void
    {
        $this->assertSame($esperado, $this->servicio->estadoPara($this->crear($estado, $prevista)));
    }

    public function test_ca138_el_umbral_es_configurable(): void
    {
        $alquiler = $this->crear('activo', '2026-12-15');

        $this->assertSame(EstadoSeguimiento::Activo, $this->servicio->estadoPara($alquiler));

        config(['maquinaria.alquileres.dias_proximo_vencimiento' => 5]);

        $this->assertSame(EstadoSeguimiento::ProximoVencer, $this->servicio->estadoPara($alquiler));
    }

    public function test_ca140_cuenta_los_dias_de_atraso_solo_de_un_alquiler_vencido(): void
    {
        $this->assertSame(5, $this->servicio->diasAtraso($this->crear('activo', '2026-12-05')));
        $this->assertSame(0, $this->servicio->diasAtraso($this->crear('activo', '2026-12-10')));
        $this->assertSame(0, $this->servicio->diasAtraso($this->crear('finalizado', '2026-12-05')));
    }

    public function test_ca139_ca142_el_filtro_de_la_base_coincide_con_el_estado_calculado(): void
    {
        $this->crear('pendiente', '2026-12-01', 'ALQ-PEN');
        $this->crear('activo', '2026-12-20', 'ALQ-ACT');
        $this->crear('activo', '2026-12-12', 'ALQ-PRO');
        $this->crear('activo', '2026-12-05', 'ALQ-VEN');
        $this->crear('finalizado', '2026-12-05', 'ALQ-FIN');
        $this->crear('cancelado', '2026-12-05', 'ALQ-CAN');

        $esperados = [
            'pendiente' => ['ALQ-PEN'],
            'activo' => ['ALQ-ACT'],
            'proximo_vencer' => ['ALQ-PRO'],
            'atrasado' => ['ALQ-VEN'],
            'finalizado' => ['ALQ-FIN'],
            'cancelado' => ['ALQ-CAN'],
        ];

        foreach ($esperados as $seguimiento => $codigos) {
            $this->assertSame($codigos, $this->servicio->aplicarFiltro(Alquiler::query(), $seguimiento)->pluck('codigo')->all(), $seguimiento);
        }

        foreach (Alquiler::query()->get() as $alquiler) {
            $this->assertSame(
                [$this->servicio->estadoPara($alquiler)->value],
                collect($esperados)->filter(fn ($codigos) => in_array($alquiler->codigo, $codigos, true))->keys()->all(),
            );
        }
    }

    public function test_ca142_el_estado_vencido_se_calcula_aunque_el_proceso_programado_no_se_haya_ejecutado(): void
    {
        $alquiler = $this->crear('activo', '2026-12-05');

        $this->assertNull($alquiler->atraso_notificado_en);
        $this->assertSame(EstadoSeguimiento::Atrasado, $this->servicio->estadoPara($alquiler));
    }

    public function test_ca140_el_proceso_programado_registra_una_sola_vez_cada_alquiler_vencido(): void
    {
        $vencido = $this->crear('activo', '2026-12-05');
        $this->crear('activo', '2026-12-12');
        $this->crear('finalizado', '2026-12-05');
        $this->crear('pendiente', '2026-12-05');

        $this->assertSame(1, $this->servicio->marcarVencidos());
        $this->assertNotNull($vencido->fresh()->atraso_notificado_en);
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'alquiler.atrasado', 'entidad_id' => $vencido->id]);

        $this->assertSame(0, $this->servicio->marcarVencidos());
        $this->assertDatabaseCount('registros_auditoria', 1);
    }
}
