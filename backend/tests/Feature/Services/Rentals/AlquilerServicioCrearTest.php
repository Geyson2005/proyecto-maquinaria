<?php

namespace Tests\Feature\Services\Rentals;

use App\Enums\EstadoAlquiler;
use App\Enums\EstadoReserva;
use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Alquiler;
use App\Models\BloqueoDisponibilidad;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\Incidencia;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Availability\ServicioDisponibilidad;
use App\Services\Rentals\ServicioAlquiler;
use App\Services\Support\GeneradorCodigos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\InteractuaConAlquileres;
use Tests\Support\ServicioAuditoriaFallida;
use Tests\TestCase;

#[CoversClass(ServicioAlquiler::class)]
class AlquilerServicioCrearTest extends TestCase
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

    private function equipo(float $tarifa = 100): Equipo
    {
        return Equipo::factory()->create(['tarifa_diaria' => $tarifa]);
    }

    public function test_ca121_ca124_crea_el_alquiler_desde_la_reserva_copiando_cliente_y_periodo_y_calcula_el_monto(): void
    {
        $reserva = $this->crearReservaActiva([$this->equipo(100), $this->equipo(250.5)]);

        $alquiler = $this->servicio->crearDesdeReserva($reserva, null, $this->actor);

        $this->assertSame(EstadoAlquiler::PendienteEntrega, $alquiler->fresh()->estado);
        $this->assertMatchesRegularExpression('/^ALQ-\d{6}$/', $alquiler->codigo);
        $this->assertSame($reserva->id, $alquiler->reserva_id);
        $this->assertSame($reserva->cliente_id, $alquiler->cliente_id);
        $this->assertSame(['2026-12-10', '2026-12-15'], [$alquiler->fresh()->fecha_inicio->toDateString(), $alquiler->fresh()->fecha_devolucion_prevista->toDateString()]);
        $this->assertSame('2103.00', $alquiler->fresh()->monto_total);
        $this->assertSame(Alquiler::MONTO_CALCULADO, $alquiler->origen_monto);
        $this->assertSame($this->actor->id, $alquiler->creado_por);
        $this->assertSame(2, $alquiler->detalles()->count());
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'alquiler.creado', 'entidad_id' => $alquiler->id, 'usuario_id' => $this->actor->id]);
    }

    public function test_ca121_la_reserva_pasa_a_convertida_y_sus_bloqueos_pasan_al_alquiler_sin_duplicarse(): void
    {
        $reserva = $this->crearReservaActiva([$this->equipo(), $this->equipo()]);

        $alquiler = $this->servicio->crearDesdeReserva($reserva, null, $this->actor);

        $this->assertSame(EstadoReserva::Convertida, $reserva->fresh()->estado);
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'reserva.convertida', 'entidad_id' => $reserva->id]);

        $bloqueos = BloqueoDisponibilidad::query()->activo()->get();

        $this->assertCount(2, $bloqueos);
        $this->assertSame($alquiler->detalles()->pluck('id')->sort()->values()->all(), $bloqueos->pluck('detalle_alquiler_id')->sort()->values()->all());
        $this->assertSame(0, $bloqueos->whereNotNull('detalle_reserva_id')->count());
    }

    public static function reservasNoActivas(): array
    {
        return [
            'cancelada' => ['cancelado'],
            'convertida' => ['convertida'],
            'vencida' => ['vencida'],
        ];
    }

    #[DataProvider('reservasNoActivas')]
    public function test_ca121_solo_una_reserva_activa_se_convierte_en_alquiler(string $estado): void
    {
        $reserva = $this->crearReservaActiva([$this->equipo()]);
        $reserva->forceFill(['estado' => $estado]);

        if ($estado === 'cancelado') {
            $reserva->forceFill(['cancelado_en' => now(), 'cancelado_por' => $this->actor->id, 'motivo_cancelacion' => 'Prueba'])->save();
        }

        $reserva->saveQuietly();

        $this->assertViolacion(fn () => $this->servicio->crearDesdeReserva($reserva, null, $this->actor), 'RESERVA_NO_ACTIVA', 422);

        $this->assertDatabaseCount('alquileres', 0);
    }

    public function test_ca121_una_reserva_con_un_alquiler_vigente_no_se_alquila_otra_vez(): void
    {
        $reserva = $this->crearReservaActiva([$this->equipo()]);
        Alquiler::factory()->desdeReserva($reserva)->create();

        $this->assertViolacion(fn () => $this->servicio->crearDesdeReserva($reserva, null, $this->actor), 'RESERVA_YA_ALQUILADA', 409);
    }

    public function test_ca044_un_cliente_desactivado_se_rechaza_al_alquilar_una_reserva(): void
    {
        $inactivo = Cliente::factory()->inactivo()->create();
        $reserva = $this->crearReservaActiva([$this->equipo()], '2026-12-10', '2026-12-15', $inactivo);

        $this->assertValidacion(fn () => $this->servicio->crearDesdeReserva($reserva, null, $this->actor), 'cliente_id');

        $this->assertDatabaseCount('alquileres', 0);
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
    public function test_ca126_un_equipo_que_dejo_de_ser_apto_rechaza_la_conversion_y_no_queda_nada_guardado(string $estado, string $motivo): void
    {
        $equipo = $this->equipo();
        $reserva = $this->crearReservaActiva([$equipo]);
        $equipo->forceFill(['estado' => $estado])->save();

        $datos = $this->assertViolacion(fn () => $this->servicio->crearDesdeReserva($reserva, null, $this->actor), 'EQUIPO_NO_DISPONIBLE', 409);

        $this->assertSame($motivo, $datos['indisponible'][0]['motivos'][0]['codigo']);
        $this->assertDatabaseCount('alquileres', 0);
        $this->assertSame(EstadoReserva::Activo, $reserva->fresh()->estado);
        $this->assertSame(1, BloqueoDisponibilidad::query()->whereNotNull('detalle_reserva_id')->count());
    }

    public function test_ca126_un_equipo_con_incidencia_abierta_rechaza_la_conversion(): void
    {
        $equipo = $this->equipo();
        $reserva = $this->crearReservaActiva([$equipo]);
        Incidencia::factory()->create(['equipo_id' => $equipo->id]);

        $datos = $this->assertViolacion(fn () => $this->servicio->crearDesdeReserva($reserva, null, $this->actor), 'EQUIPO_NO_DISPONIBLE', 409);

        $this->assertSame('INCIDENCIA_ABIERTA', $datos['indisponible'][0]['motivos'][0]['codigo']);
    }

    public function test_ca124_el_monto_manual_se_guarda_y_sin_monto_el_equipo_sin_tarifa_lo_exige(): void
    {
        $sinTarifa = Equipo::factory()->create(['tarifa_diaria' => null]);
        $reserva = $this->crearReservaActiva([$sinTarifa]);

        $this->assertValidacion(fn () => $this->servicio->crearDesdeReserva($reserva, null, $this->actor), 'monto_total');

        $alquiler = $this->servicio->crearDesdeReserva($reserva, '500', $this->actor);

        $this->assertSame('500.00', $alquiler->fresh()->monto_total);
        $this->assertSame(Alquiler::MONTO_MANUAL, $alquiler->origen_monto);
    }

    public function test_ca124_un_monto_cero_es_valido_y_uno_negativo_se_rechaza(): void
    {
        $this->assertSame('0.00', $this->servicio->crearDesdeReserva($this->crearReservaActiva([$this->equipo()]), '0', $this->actor)->fresh()->monto_total);

        $otra = $this->crearReservaActiva([$this->equipo()]);

        $this->assertValidacion(fn () => $this->servicio->crearDesdeReserva($otra, '-1', $this->actor), 'monto_total');
    }

    public function test_ca121_si_falla_la_auditoria_no_queda_nada_y_la_reserva_sigue_activa(): void
    {
        $this->app->bind(ServicioAuditoria::class, ServicioAuditoriaFallida::class);
        $servicio = $this->app->make(ServicioAlquiler::class);
        $reserva = $this->crearReservaActiva([$this->equipo()]);

        try {
            $servicio->crearDesdeReserva($reserva, null, $this->actor);

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertDatabaseCount('alquileres', 0);
            $this->assertSame(EstadoReserva::Activo, $reserva->fresh()->estado);
            $this->assertSame(1, BloqueoDisponibilidad::query()->whereNotNull('detalle_reserva_id')->count());
        }
    }

    public function test_ca122_crea_un_alquiler_directo_que_bloquea_el_periodo(): void
    {
        $cliente = Cliente::factory()->create();
        $equipo = $this->equipo(200);

        $alquiler = $this->servicio->crearDirecto($this->datosAlquilerDirecto($cliente, [$equipo->id]), $this->actor);

        $this->assertNull($alquiler->reserva_id);
        $this->assertSame(EstadoAlquiler::PendienteEntrega, $alquiler->fresh()->estado);
        $this->assertSame('1200.00', $alquiler->fresh()->monto_total);
        $this->assertSame(1, BloqueoDisponibilidad::query()->activo()->whereNotNull('detalle_alquiler_id')->count());
        $this->assertSame('ALQUILADO', $this->app->make(ServicioDisponibilidad::class)->motivosPara($equipo, '2026-12-12', '2026-12-13')[0]['codigo']);
    }

    public function test_ca122_los_periodos_contiguos_se_permiten_y_el_dia_limite_compartido_se_rechaza(): void
    {
        $cliente = Cliente::factory()->create();
        $equipo = $this->equipo();

        $this->servicio->crearDirecto($this->datosAlquilerDirecto($cliente, [$equipo->id]), $this->actor);
        $this->servicio->crearDirecto($this->datosAlquilerDirecto($cliente, [$equipo->id], ['fecha_inicio' => '2026-12-16', 'fecha_devolucion_prevista' => '2026-12-20']), $this->actor);

        $this->assertViolacion(
            fn () => $this->servicio->crearDirecto($this->datosAlquilerDirecto($cliente, [$equipo->id], ['fecha_inicio' => '2026-12-20', 'fecha_devolucion_prevista' => '2026-12-22']), $this->actor),
            'EQUIPO_NO_DISPONIBLE',
            409,
        );

        $this->assertSame(2, Alquiler::query()->count());
    }

    public function test_ca123_valida_el_cliente_las_fechas_y_los_equipos(): void
    {
        $cliente = Cliente::factory()->create();
        $equipo = $this->equipo();

        $this->assertValidacion(fn () => $this->servicio->crearDirecto($this->datosAlquilerDirecto($cliente, [$equipo->id], ['fecha_inicio' => '2026-10-31']), $this->actor), 'fecha_inicio');
        $this->assertValidacion(fn () => $this->servicio->crearDirecto($this->datosAlquilerDirecto($cliente, [$equipo->id], ['fecha_devolucion_prevista' => '2026-12-01']), $this->actor), 'fecha_devolucion_prevista');
        $this->assertValidacion(fn () => $this->servicio->crearDirecto($this->datosAlquilerDirecto($cliente, []), $this->actor), 'ids_equipos');
        $this->assertValidacion(fn () => $this->servicio->crearDirecto($this->datosAlquilerDirecto($cliente, [999999]), $this->actor), 'ids_equipos');
        $this->assertValidacion(fn () => $this->servicio->crearDirecto($this->datosAlquilerDirecto(Cliente::factory()->inactivo()->create(), [$equipo->id]), $this->actor), 'cliente_id');

        $this->assertDatabaseCount('alquileres', 0);
    }

    public function test_ca125_si_otro_registro_ocupo_el_equipo_se_rechaza_con_409_y_no_queda_nada(): void
    {
        $libre = $this->equipo();
        $ocupado = $this->equipo();
        $this->bloquear($ocupado, '2026-12-12', '2026-12-13', 'reserva');

        $datos = $this->assertViolacion(
            fn () => $this->servicio->crearDirecto($this->datosAlquilerDirecto(Cliente::factory()->create(), [$libre->id, $ocupado->id]), $this->actor),
            'EQUIPO_NO_DISPONIBLE',
            409,
        );

        $this->assertSame($ocupado->codigo, $datos['indisponible'][0]['codigo']);
        $this->assertDatabaseCount('alquileres', 0);
        $this->assertSame(1, BloqueoDisponibilidad::query()->count());
    }

    #[DataProvider('equiposNoAptos')]
    public function test_ca126_un_equipo_no_apto_no_se_alquila_de_forma_directa(string $estado, string $motivo): void
    {
        $equipo = Equipo::factory()->create(['estado' => $estado]);

        $datos = $this->assertViolacion(
            fn () => $this->servicio->crearDirecto($this->datosAlquilerDirecto(Cliente::factory()->create(), [$equipo->id]), $this->actor),
            'EQUIPO_NO_DISPONIBLE',
            409,
        );

        $this->assertSame($motivo, $datos['indisponible'][0]['motivos'][0]['codigo']);
    }

    public function test_ca127_en_una_carrera_la_base_de_datos_rechaza_el_segundo_alquiler_y_se_revierte_todo(): void
    {
        $equipo = $this->equipo();
        $cliente = Cliente::factory()->create();
        $this->servicio->crearDirecto($this->datosAlquilerDirecto($cliente, [$equipo->id]), $this->actor);

        // Simula que la comprobación previa no ve el alquiler que otro proceso acaba de confirmar.
        $ciego = new class extends ServicioDisponibilidad
        {
            public function motivosPara(Equipo $equipos, string $inicio, ?string $fin, ?Collection $bloqueos = null): array
            {
                return [];
            }
        };
        $servicioCiego = new ServicioAlquiler($this->app->make(ServicioAuditoria::class), $ciego, $this->app->make(GeneradorCodigos::class));

        $this->assertViolacion(
            fn () => $servicioCiego->crearDirecto($this->datosAlquilerDirecto($cliente, [$equipo->id], ['fecha_inicio' => '2026-12-12', 'fecha_devolucion_prevista' => '2026-12-18']), $this->actor),
            'EQUIPO_NO_DISPONIBLE',
            409,
        );

        $this->assertSame(1, Alquiler::query()->count());
        $this->assertSame(1, BloqueoDisponibilidad::query()->count());
    }

    public function test_ca127_varios_intentos_para_el_mismo_equipo_y_periodo_dejan_un_solo_alquiler(): void
    {
        $equipo = $this->equipo();
        $cliente = Cliente::factory()->create();
        $aceptados = 0;

        foreach (range(1, 5) as $ignorado) {
            try {
                $this->servicio->crearDirecto($this->datosAlquilerDirecto($cliente, [$equipo->id]), $this->actor);
                $aceptados++;
            } catch (ExcepcionReglaNegocio) {
                // Se espera: el equipo ya está comprometido.
            }
        }

        $this->assertSame(1, $aceptados);
        $this->assertSame(1, BloqueoDisponibilidad::query()->where('equipo_id', $equipo->id)->count());
    }

    public function test_ca122_si_falla_la_auditoria_el_alquiler_directo_no_deja_nada(): void
    {
        $this->app->bind(ServicioAuditoria::class, ServicioAuditoriaFallida::class);
        $servicio = $this->app->make(ServicioAlquiler::class);

        try {
            $servicio->crearDirecto($this->datosAlquilerDirecto(Cliente::factory()->create(), [$this->equipo()->id]), $this->actor);

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertDatabaseCount('alquileres', 0);
            $this->assertDatabaseCount('detalles_alquileres', 0);
            $this->assertDatabaseCount('bloqueos_disponibilidad', 0);
        }
    }
}
