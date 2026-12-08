<?php

namespace Tests\Feature\Services\Rentals;

use App\Enums\EstadoAlquiler;
use App\Models\Alquiler;
use App\Models\BloqueoDisponibilidad;
use App\Models\Cliente;
use App\Models\DetalleAlquiler;
use App\Models\Equipo;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Availability\ServicioDisponibilidad;
use App\Services\Rentals\ServicioAlquiler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\InteractuaConAlquileres;
use Tests\Support\ServicioAuditoriaFallida;
use Tests\TestCase;

#[CoversClass(ServicioAlquiler::class)]
class AlquilerServicioCancelarTest extends TestCase
{
    use InteractuaConAlquileres;
    use RefreshDatabase;

    private ServicioAlquiler $servicio;

    private Usuario $actor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-01');
        $this->servicio = $this->app->make(ServicioAlquiler::class);
        $this->actor = $this->encargado();
    }

    public function test_ca130_cancela_con_motivo_libera_la_disponibilidad_y_no_cambia_el_estado_de_los_equipos(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo]);
        $quien = $this->administrador();

        $cancelado = $this->servicio->cancelar($alquiler, '  El cliente desistió  ', $quien);

        $this->assertSame(EstadoAlquiler::Cancelado, $cancelado->fresh()->estado);
        $this->assertSame('El cliente desistió', $cancelado->fresh()->motivo_cancelacion);
        $this->assertSame($quien->id, $cancelado->fresh()->cancelado_por);
        $this->assertNotNull($cancelado->fresh()->cancelado_en);
        $this->assertSame(0, BloqueoDisponibilidad::query()->activo()->count());
        $this->assertSame('disponible', $equipo->fresh()->estado->value);
        $this->assertSame([], $this->app->make(ServicioDisponibilidad::class)->motivosPara($equipo, '2026-12-12', '2026-12-13'));
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'alquiler.cancelado', 'entidad_id' => $alquiler->id]);
    }

    public function test_ca130_el_motivo_es_obligatorio_y_el_alquiler_sigue_pendiente(): void
    {
        $alquiler = $this->crearAlquiler([Equipo::factory()->create()]);

        $this->assertValidacion(fn () => $this->servicio->cancelar($alquiler, '   ', $this->actor), 'motivo');

        $this->assertSame(EstadoAlquiler::PendienteEntrega, $alquiler->fresh()->estado);
        $this->assertSame(1, BloqueoDisponibilidad::query()->activo()->count());
    }

    public function test_ca130_tras_cancelar_el_mismo_periodo_se_puede_alquilar_otra_vez(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo]);
        $this->servicio->cancelar($alquiler, 'Cambio de planes', $this->actor);

        $nuevo = $this->servicio->crearDirecto($this->datosAlquilerDirecto(Cliente::factory()->create(), [$equipo->id]), $this->actor);

        $this->assertSame(EstadoAlquiler::PendienteEntrega, $nuevo->fresh()->estado);
    }

    public function test_ca130_un_alquiler_con_entregas_parciales_no_se_cancela(): void
    {
        $alquiler = $this->crearAlquiler([Equipo::factory()->create(), Equipo::factory()->create()]);
        DetalleAlquiler::query()->where('alquiler_id', $alquiler->id)->orderBy('id')->first()
            ->forceFill(['estado' => 'entregado', 'fecha_entrega' => '2026-12-10'])->save();

        $this->assertViolacion(fn () => $this->servicio->cancelar($alquiler, 'Motivo', $this->actor), 'ALQUILER_TIENE_ENTREGAS', 409);

        $this->assertSame(EstadoAlquiler::PendienteEntrega, $alquiler->fresh()->estado);
    }

    public static function estadosNoCancelables(): array
    {
        return [
            'activo' => ['activo'],
            'finalizado' => ['finalizado'],
            'cancelado' => ['cancelado'],
        ];
    }

    #[DataProvider('estadosNoCancelables')]
    public function test_ca130_solo_se_cancela_un_alquiler_pendiente_de_entrega(string $estado): void
    {
        $alquiler = match ($estado) {
            'activo' => $this->crearAlquiler([Equipo::factory()->create()], 'activo'),
            'finalizado' => Alquiler::factory()->finalizado()->create(),
            default => Alquiler::factory()->cancelado()->create(),
        };

        $this->assertViolacion(fn () => $this->servicio->cancelar($alquiler, 'Motivo', $this->actor), 'ALQUILER_NO_CANCELABLE', 422);

        $this->assertSame($estado, $alquiler->fresh()->estado->value);
    }

    public function test_ca130_la_cancelacion_es_atomica_si_falla_la_auditoria(): void
    {
        $alquiler = $this->crearAlquiler([Equipo::factory()->create()]);

        $this->app->bind(ServicioAuditoria::class, ServicioAuditoriaFallida::class);
        $servicio = $this->app->make(ServicioAlquiler::class);

        try {
            $servicio->cancelar($alquiler, 'Motivo', $this->actor);

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertSame(EstadoAlquiler::PendienteEntrega, $alquiler->fresh()->estado);
            $this->assertSame(1, BloqueoDisponibilidad::query()->activo()->count());
        }
    }
}
