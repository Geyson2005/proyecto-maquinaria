<?php

namespace Tests\Feature\Services\Reservations;

use App\Enums\EstadoReserva;
use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\BloqueoDisponibilidad;
use App\Models\CategoriaEquipo;
use App\Models\Cliente;
use App\Models\DetalleReserva;
use App\Models\Equipo;
use App\Models\RegistroAuditoria;
use App\Models\Reserva;
use App\Models\SolicitudAlquiler;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Availability\ServicioDisponibilidad;
use App\Services\Reservations\ServicioReserva;
use App\Services\Support\GeneradorCodigos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\InteractuaConReservas;
use Tests\Support\ServicioAuditoriaFallida;
use Tests\TestCase;

#[CoversClass(ServicioReserva::class)]
class ReservaServicioCrearTest extends TestCase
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

    private function bloqueosDe(Reserva $reserva)
    {
        return BloqueoDisponibilidad::query()->whereIn('detalle_reserva_id', $reserva->detalles()->pluck('id'))->get();
    }

    public function test_ca102_crea_la_reserva_desde_una_solicitud_aprobada_copiando_cliente_y_periodo(): void
    {
        $equipos = [Equipo::factory()->create(), Equipo::factory()->create()];
        $solicitud = $this->crearSolicitud($equipos, 'aprobada');

        $reserva = $this->servicio->crearDesdeSolicitud($solicitud, [], null, $this->actor);

        $this->assertSame(EstadoReserva::Activo, $reserva->fresh()->estado);
        $this->assertMatchesRegularExpression('/^RES-\d{6}$/', $reserva->codigo);
        $this->assertSame($solicitud->id, $reserva->solicitud_alquiler_id);
        $this->assertSame($solicitud->cliente_id, $reserva->cliente_id);
        $this->assertSame(['2026-12-10', '2026-12-15'], [$reserva->fresh()->fecha_inicio->toDateString(), $reserva->fresh()->fecha_fin->toDateString()]);
        $this->assertSame($this->actor->id, $reserva->creado_por);
        $this->assertSame(2, $reserva->detalles()->count());
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'reserva.creada', 'entidad_id' => $reserva->id, 'usuario_id' => $this->actor->id]);
    }

    public static function solicitudesNoAprobadas(): array
    {
        return [
            'pendiente' => ['pendiente'],
            'rechazada' => ['rechazada'],
            'cancelada' => ['cancelado'],
        ];
    }

    #[DataProvider('solicitudesNoAprobadas')]
    public function test_ca103_una_solicitud_que_no_esta_aprobada_no_se_puede_reservar(string $estado): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()], $estado);

        $this->assertViolacion(fn () => $this->servicio->crearDesdeSolicitud($solicitud, [], null, $this->actor), 'SOLICITUD_NO_APROBADA', 422);

        $this->assertDatabaseCount('reservas', 0);
    }

    public function test_ca103_una_solicitud_solo_puede_tener_una_reserva_vigente(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()], 'aprobada');
        $this->servicio->crearDesdeSolicitud($solicitud, [], null, $this->actor);

        $this->assertViolacion(fn () => $this->servicio->crearDesdeSolicitud($solicitud, [], null, $this->actor), 'SOLICITUD_YA_RESERVADA', 409);

        $this->assertSame(1, Reserva::query()->count());
    }

    public function test_ca103_tras_cancelar_la_reserva_se_puede_crear_otra_para_la_misma_solicitud(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()], 'aprobada');
        $primera = $this->servicio->crearDesdeSolicitud($solicitud, [], null, $this->actor);
        $this->servicio->cancelar($primera, 'El cliente desistió', $this->actor);

        $segunda = $this->servicio->crearDesdeSolicitud($solicitud, [], null, $this->actor);

        $this->assertSame(EstadoReserva::Activo, $segunda->fresh()->estado);
        $this->assertSame(2, Reserva::query()->where('solicitud_alquiler_id', $solicitud->id)->count());
    }

    public function test_ca103_una_solicitud_sin_cliente_registrado_no_se_puede_reservar_hasta_vincularlo(): void
    {
        $solicitud = SolicitudAlquiler::factory()->desdeAsistente()->aprobada()->entreFechas('2026-12-10', '2026-12-15')->create();
        $solicitud->detalles()->create(['equipo_id' => Equipo::factory()->create()->id]);

        $this->assertValidacion(fn () => $this->servicio->crearDesdeSolicitud($solicitud, [], null, $this->actor), 'cliente_id');
    }

    public function test_ca104_la_solicitud_por_categoria_se_reserva_con_los_equipos_elegidos(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        $equipos = Equipo::factory()->count(3)->create(['categoria_id' => $categoria->id]);
        $solicitud = $this->crearSolicitud([], 'aprobada');
        $solicitud->detalles()->create(['categoria_id' => $categoria->id, 'cantidad' => 2]);

        $reserva = $this->servicio->crearDesdeSolicitud($solicitud, [$equipos[0]->id, $equipos[2]->id], null, $this->actor);

        $this->assertEqualsCanonicalizing([$equipos[0]->id, $equipos[2]->id], $reserva->detalles()->pluck('equipo_id')->all());
    }

    public function test_ca104_una_solicitud_con_equipos_y_categorias_combina_ambos(): void
    {
        $concreto = Equipo::factory()->create();
        $categoria = CategoriaEquipo::factory()->create();
        $elegido = Equipo::factory()->create(['categoria_id' => $categoria->id]);
        $solicitud = $this->crearSolicitud([$concreto], 'aprobada');
        $solicitud->detalles()->create(['categoria_id' => $categoria->id, 'cantidad' => 1]);

        $reserva = $this->servicio->crearDesdeSolicitud($solicitud, [$elegido->id], null, $this->actor);

        $this->assertEqualsCanonicalizing([$concreto->id, $elegido->id], $reserva->detalles()->pluck('equipo_id')->all());
    }

    public function test_ca104_exige_exactamente_la_cantidad_pedida_de_la_categoria(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        $equipos = Equipo::factory()->count(3)->create(['categoria_id' => $categoria->id]);
        $solicitud = $this->crearSolicitud([], 'aprobada');
        $solicitud->detalles()->create(['categoria_id' => $categoria->id, 'cantidad' => 2]);

        $this->assertValidacion(fn () => $this->servicio->crearDesdeSolicitud($solicitud, [$equipos[0]->id], null, $this->actor), 'ids_equipos');
        $this->assertValidacion(fn () => $this->servicio->crearDesdeSolicitud($solicitud, [], null, $this->actor), 'ids_equipos');

        $this->assertDatabaseCount('reservas', 0);
    }

    public function test_ca104_rechaza_equipos_de_otra_categoria_o_ajenos_a_la_solicitud(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        $propio = Equipo::factory()->create(['categoria_id' => $categoria->id]);
        $ajeno = Equipo::factory()->create();
        $solicitud = $this->crearSolicitud([], 'aprobada');
        $solicitud->detalles()->create(['categoria_id' => $categoria->id, 'cantidad' => 1]);

        $this->assertValidacion(fn () => $this->servicio->crearDesdeSolicitud($solicitud, [$ajeno->id], null, $this->actor), 'ids_equipos');
        $this->assertValidacion(fn () => $this->servicio->crearDesdeSolicitud($solicitud, [$propio->id, $ajeno->id], null, $this->actor), 'ids_equipos');
    }

    public function test_ca105_crea_una_reserva_directa_sin_solicitud(): void
    {
        $cliente = Cliente::factory()->create();
        $equipo = Equipo::factory()->create();

        $reserva = $this->servicio->crearDirecto($this->datosReservaDirecta($cliente, [$equipo->id]), $this->actor);

        $this->assertNull($reserva->solicitud_alquiler_id);
        $this->assertSame($cliente->id, $reserva->cliente_id);
        $this->assertSame(EstadoReserva::Activo, $reserva->fresh()->estado);
        $this->assertSame(1, $reserva->detalles()->count());
    }

    public function test_ca105_la_reserva_directa_rechaza_cliente_desactivado_fechas_pasadas_y_equipos_invalidos(): void
    {
        $cliente = Cliente::factory()->create();
        $equipo = Equipo::factory()->create();

        $this->assertValidacion(
            fn () => $this->servicio->crearDirecto($this->datosReservaDirecta(Cliente::factory()->inactivo()->create(), [$equipo->id]), $this->actor),
            'cliente_id',
        );
        $this->assertValidacion(
            fn () => $this->servicio->crearDirecto($this->datosReservaDirecta($cliente, [$equipo->id], ['fecha_inicio' => '2026-10-31']), $this->actor),
            'fecha_inicio',
        );
        $this->assertValidacion(fn () => $this->servicio->crearDirecto($this->datosReservaDirecta($cliente, []), $this->actor), 'ids_equipos');
        $this->assertValidacion(fn () => $this->servicio->crearDirecto($this->datosReservaDirecta($cliente, [999999]), $this->actor), 'ids_equipos');

        $this->assertDatabaseCount('reservas', 0);
    }

    public function test_ca105_guarda_la_fecha_de_vencimiento_cuando_se_indica(): void
    {
        $reserva = $this->servicio->crearDirecto(
            $this->datosReservaDirecta(Cliente::factory()->create(), [Equipo::factory()->create()->id], ['vence_en' => '2026-11-20 12:00:00']),
            $this->actor,
        );

        $this->assertSame('2026-11-20', $reserva->fresh()->vence_en->toDateString());
    }

    public function test_ca106_si_otro_registro_ocupo_el_equipo_se_rechaza_con_409_y_nada_queda_guardado(): void
    {
        $equipo = Equipo::factory()->create(['codigo' => 'EXC-001']);
        $solicitud = $this->crearSolicitud([$equipo], 'aprobada');
        $this->bloquear($equipo, '2026-12-12', '2026-12-13', 'reserva');

        $datos = $this->assertViolacion(fn () => $this->servicio->crearDesdeSolicitud($solicitud, [], null, $this->actor), 'EQUIPO_NO_DISPONIBLE', 409);

        $this->assertSame('EXC-001', $datos['indisponible'][0]['codigo']);
        $this->assertDatabaseCount('reservas', 0);
        $this->assertDatabaseCount('detalles_reservas', 0);
        $this->assertSame(1, BloqueoDisponibilidad::query()->count());
    }

    public function test_ca106_si_un_equipo_de_varios_esta_ocupado_no_se_reserva_ninguno(): void
    {
        $libre = Equipo::factory()->create();
        $ocupado = Equipo::factory()->create();
        $this->bloquear($ocupado, '2026-12-12', '2026-12-13', 'alquiler');
        $cliente = Cliente::factory()->create();

        $this->assertViolacion(
            fn () => $this->servicio->crearDirecto($this->datosReservaDirecta($cliente, [$libre->id, $ocupado->id]), $this->actor),
            'EQUIPO_NO_DISPONIBLE',
            409,
        );

        $this->assertDatabaseCount('reservas', 0);
        $this->assertSame(1, BloqueoDisponibilidad::query()->count());
        $this->assertSame(1, BloqueoDisponibilidad::query()->count(), 'El equipo libre no debe quedar bloqueado.');
    }

    public function test_ca106_un_equipo_inactivo_en_mantenimiento_o_danado_no_se_reserva(): void
    {
        $cliente = Cliente::factory()->create();

        foreach ([Equipo::factory()->inactivo()->create(), Equipo::factory()->enMantenimiento()->create(), Equipo::factory()->danado()->create()] as $equipo) {
            $this->assertViolacion(
                fn () => $this->servicio->crearDirecto($this->datosReservaDirecta($cliente, [$equipo->id]), $this->actor),
                'EQUIPO_NO_DISPONIBLE',
                409,
            );
        }

        $this->assertDatabaseCount('reservas', 0);
    }

    public function test_ca107_cada_equipo_queda_con_su_bloqueo_y_deja_de_estar_disponible_en_el_periodo(): void
    {
        $equipos = [Equipo::factory()->create(), Equipo::factory()->create()];
        $reserva = $this->servicio->crearDirecto(
            $this->datosReservaDirecta(Cliente::factory()->create(), [$equipos[0]->id, $equipos[1]->id]),
            $this->actor,
        );

        $bloqueos = $this->bloqueosDe($reserva);
        $disponibilidad = $this->app->make(ServicioDisponibilidad::class);

        $this->assertCount(2, $bloqueos);
        $this->assertSame(['2026-12-10', '2026-12-15'], [$bloqueos[0]->fecha_inicio->toDateString(), $bloqueos[0]->fecha_fin->toDateString()]);
        $this->assertSame('RESERVADO', $disponibilidad->motivosPara($equipos[0], '2026-12-12', '2026-12-13')[0]['codigo']);
        $this->assertSame('disponible', $equipos[0]->fresh()->estado->value);
    }

    public function test_ca107_los_periodos_contiguos_se_permiten_y_el_dia_limite_compartido_se_rechaza(): void
    {
        $equipo = Equipo::factory()->create();
        $cliente = Cliente::factory()->create();

        $this->servicio->crearDirecto($this->datosReservaDirecta($cliente, [$equipo->id], ['fecha_inicio' => '2026-12-10', 'fecha_fin' => '2026-12-15']), $this->actor);
        $this->servicio->crearDirecto($this->datosReservaDirecta($cliente, [$equipo->id], ['fecha_inicio' => '2026-12-16', 'fecha_fin' => '2026-12-20']), $this->actor);

        $this->assertViolacion(
            fn () => $this->servicio->crearDirecto($this->datosReservaDirecta($cliente, [$equipo->id], ['fecha_inicio' => '2026-12-20', 'fecha_fin' => '2026-12-22']), $this->actor),
            'EQUIPO_NO_DISPONIBLE',
            409,
        );

        $this->assertSame(2, Reserva::query()->count());
    }

    public function test_ca108_en_una_carrera_la_base_de_datos_rechaza_la_segunda_reserva_y_se_revierte_todo(): void
    {
        $equipo = Equipo::factory()->create();
        $cliente = Cliente::factory()->create();
        $this->servicio->crearDirecto($this->datosReservaDirecta($cliente, [$equipo->id]), $this->actor);

        // Simula que la comprobación previa no ve la reserva que otro proceso acaba de confirmar.
        $ciego = new class extends ServicioDisponibilidad
        {
            public function motivosPara(Equipo $equipos, string $inicio, ?string $fin, ?Collection $bloqueos = null): array
            {
                return [];
            }
        };
        $servicioCiego = new ServicioReserva($this->app->make(ServicioAuditoria::class), $ciego, $this->app->make(GeneradorCodigos::class));

        $this->assertViolacion(
            fn () => $servicioCiego->crearDirecto($this->datosReservaDirecta($cliente, [$equipo->id], ['fecha_inicio' => '2026-12-12', 'fecha_fin' => '2026-12-18']), $this->actor),
            'EQUIPO_NO_DISPONIBLE',
            409,
        );

        $this->assertSame(1, Reserva::query()->count());
        $this->assertSame(1, DetalleReserva::query()->count());
        $this->assertSame(1, BloqueoDisponibilidad::query()->count());
    }

    public function test_ca108_varios_intentos_para_el_mismo_equipo_y_periodo_dejan_una_sola_reserva(): void
    {
        $equipo = Equipo::factory()->create();
        $cliente = Cliente::factory()->create();
        $aceptadas = 0;

        foreach (range(1, 5) as $ignorado) {
            try {
                $this->servicio->crearDirecto($this->datosReservaDirecta($cliente, [$equipo->id]), $this->actor);
                $aceptadas++;
            } catch (ExcepcionReglaNegocio) {
                // Se espera: el equipo ya está reservado.
            }
        }

        $this->assertSame(1, $aceptadas);
        $this->assertSame(1, BloqueoDisponibilidad::query()->where('equipo_id', $equipo->id)->count());
    }

    public function test_ca102_si_falla_la_auditoria_no_queda_ninguna_reserva_ni_bloqueo(): void
    {
        $this->app->bind(ServicioAuditoria::class, ServicioAuditoriaFallida::class);
        $servicio = $this->app->make(ServicioReserva::class);
        $equipo = Equipo::factory()->create();

        try {
            $servicio->crearDirecto($this->datosReservaDirecta(Cliente::factory()->create(), [$equipo->id]), $this->actor);

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertDatabaseCount('reservas', 0);
            $this->assertDatabaseCount('detalles_reservas', 0);
            $this->assertDatabaseCount('bloqueos_disponibilidad', 0);
        }
    }

    public function test_ca102_audita_la_creacion_con_los_equipos_reservados(): void
    {
        $equipo = Equipo::factory()->create();

        $reserva = $this->servicio->crearDirecto($this->datosReservaDirecta(Cliente::factory()->create(), [$equipo->id]), $this->actor);

        $registro = RegistroAuditoria::query()->where('accion', 'reserva.creada')->firstOrFail();

        $this->assertSame($reserva->id, $registro->entidad_id);
        $this->assertSame([$equipo->id], $registro->valores_nuevos['ids_equipos']);
    }
}
