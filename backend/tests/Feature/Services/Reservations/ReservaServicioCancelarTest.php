<?php

namespace Tests\Feature\Services\Reservations;

use App\Enums\EstadoReserva;
use App\Models\BloqueoDisponibilidad;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\RegistroAuditoria;
use App\Models\Reserva;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Availability\ServicioDisponibilidad;
use App\Services\Reservations\ServicioReserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\InteractuaConReservas;
use Tests\Support\ServicioAuditoriaFallida;
use Tests\TestCase;

#[CoversClass(ServicioReserva::class)]
class ReservaServicioCancelarTest extends TestCase
{
    use InteractuaConReservas;
    use RefreshDatabase;

    private ServicioReserva $servicio;

    private Usuario $actor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-01');
        $this->servicio = $this->app->make(ServicioReserva::class);
        $this->actor = $this->encargado();
    }

    private function reservar(Equipo $equipo, string $inicio = '2026-12-10', string $fin = '2026-12-15'): Reserva
    {
        return $this->servicio->crearDirecto(
            $this->datosReservaDirecta(Cliente::factory()->create(), [$equipo->id], ['fecha_inicio' => $inicio, 'fecha_fin' => $fin]),
            $this->actor,
        );
    }

    public function test_ca109_cancela_la_reserva_con_motivo_usuario_y_fecha(): void
    {
        $reserva = $this->reservar(Equipo::factory()->create());
        $quien = $this->administrador();

        $cancelada = $this->servicio->cancelar($reserva, '  El cliente desistió  ', $quien);

        $this->assertSame(EstadoReserva::Cancelado, $cancelada->fresh()->estado);
        $this->assertSame('El cliente desistió', $cancelada->fresh()->motivo_cancelacion);
        $this->assertSame($quien->id, $cancelada->fresh()->cancelado_por);
        $this->assertSame('2026-11-01', $cancelada->fresh()->cancelado_en->toDateString());
    }

    public function test_ca109_audita_la_cancelacion_con_el_motivo(): void
    {
        $reserva = $this->reservar(Equipo::factory()->create());

        $this->servicio->cancelar($reserva, 'El cliente desistió', $this->actor);

        $registro = RegistroAuditoria::query()->where('accion', 'reserva.cancelada')->firstOrFail();

        $this->assertSame('activo', $registro->valores_anteriores['estado']);
        $this->assertSame('El cliente desistió', $registro->valores_nuevos['motivo']);
    }

    public function test_ca110_el_motivo_es_obligatorio_y_la_reserva_sigue_activa(): void
    {
        $reserva = $this->reservar(Equipo::factory()->create());

        $this->assertValidacion(fn () => $this->servicio->cancelar($reserva, '   ', $this->actor), 'motivo');

        $this->assertSame(EstadoReserva::Activo, $reserva->fresh()->estado);
        $this->assertSame(1, BloqueoDisponibilidad::query()->activo()->count());
    }

    public function test_ca111_libera_los_bloqueos_sin_borrarlos_y_el_equipo_vuelve_a_estar_disponible(): void
    {
        $equipo = Equipo::factory()->create();
        $reserva = $this->reservar($equipo);
        $disponibilidad = $this->app->make(ServicioDisponibilidad::class);

        $this->assertNotSame([], $disponibilidad->motivosPara($equipo, '2026-12-12', '2026-12-13'));

        $this->servicio->cancelar($reserva, 'El cliente desistió', $this->actor);

        $bloqueo = BloqueoDisponibilidad::query()->where('equipo_id', $equipo->id)->sole();

        $this->assertNotNull($bloqueo->liberado_en);
        $this->assertSame('Reserva cancelada: El cliente desistió', $bloqueo->motivo_liberacion);
        $this->assertSame([], $disponibilidad->motivosPara($equipo, '2026-12-12', '2026-12-13'));
    }

    public function test_ca111_tras_cancelar_el_mismo_periodo_se_puede_reservar_otra_vez(): void
    {
        $equipo = Equipo::factory()->create();
        $reserva = $this->reservar($equipo);
        $this->servicio->cancelar($reserva, 'Cambio de planes', $this->actor);

        $nueva = $this->reservar($equipo, '2026-12-12', '2026-12-18');

        $this->assertSame(EstadoReserva::Activo, $nueva->fresh()->estado);
    }

    public function test_ca111_solo_se_liberan_los_bloqueos_de_la_reserva_cancelada(): void
    {
        $equipoA = Equipo::factory()->create();
        $equipoB = Equipo::factory()->create();
        $reservaA = $this->reservar($equipoA);
        $this->reservar($equipoB);

        $this->servicio->cancelar($reservaA, 'Cambio de planes', $this->actor);

        $this->assertSame(1, BloqueoDisponibilidad::query()->activo()->count());
        $this->assertSame($equipoB->id, BloqueoDisponibilidad::query()->activo()->sole()->equipo_id);
    }

    public function test_ca111_la_solicitud_sigue_aprobada_y_puede_reservarse_de_nuevo(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()], 'aprobada');
        $reserva = $this->servicio->crearDesdeSolicitud($solicitud, [], null, $this->actor);

        $this->servicio->cancelar($reserva, 'Cambio de planes', $this->actor);

        $this->assertSame('aprobada', $solicitud->fresh()->estado->value);
    }

    public static function estadosNoCancelables(): array
    {
        return [
            'cancelada' => ['cancelado'],
            'convertida' => ['convertida'],
            'vencida' => ['vencida'],
        ];
    }

    #[DataProvider('estadosNoCancelables')]
    public function test_ca112_solo_se_puede_cancelar_una_reserva_activa(string $estado): void
    {
        $fabrica = Reserva::factory();
        $reserva = match ($estado) {
            'cancelado' => $fabrica->cancelado()->create(),
            'convertida' => $fabrica->convertida()->create(),
            default => $fabrica->vencida()->create(),
        };

        $this->assertViolacion(fn () => $this->servicio->cancelar($reserva, 'Motivo', $this->actor), 'RESERVA_NO_CANCELABLE', 422);

        $this->assertSame($estado, $reserva->fresh()->estado->value);
    }

    public function test_ca109_la_cancelacion_es_atomica_si_falla_la_auditoria(): void
    {
        $reserva = $this->reservar(Equipo::factory()->create());

        $this->app->bind(ServicioAuditoria::class, ServicioAuditoriaFallida::class);
        $servicio = $this->app->make(ServicioReserva::class);

        try {
            $servicio->cancelar($reserva, 'El cliente desistió', $this->actor);

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertSame(EstadoReserva::Activo, $reserva->fresh()->estado);
            $this->assertSame(1, BloqueoDisponibilidad::query()->activo()->count());
        }
    }
}
