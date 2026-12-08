<?php

namespace Tests\Feature\Services\RentalRequests;

use App\Enums\EstadoSolicitud;
use App\Enums\OrigenSolicitud;
use App\Models\CategoriaEquipo;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\RegistroAuditoria;
use App\Models\Reserva;
use App\Models\SolicitudAlquiler;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\RentalRequests\ServicioSolicitudAlquiler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\InteractuaConReservas;
use Tests\Support\ServicioAuditoriaFallida;
use Tests\TestCase;

#[CoversClass(ServicioSolicitudAlquiler::class)]
class AlquilerSolicitudServicioTest extends TestCase
{
    use InteractuaConReservas;
    use RefreshDatabase;

    private ServicioSolicitudAlquiler $servicio;

    private Usuario $actor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-01');
        $this->servicio = $this->app->make(ServicioSolicitudAlquiler::class);
        $this->actor = $this->encargado();
    }

    public function test_ca091_registra_la_solicitud_pendiente_con_codigo_creador_items_y_auditoria(): void
    {
        $equipo = Equipo::factory()->create();
        $cliente = Cliente::factory()->create();

        $solicitud = $this->servicio->crear($this->datosSolicitud([['equipo_id' => $equipo->id]], $cliente), $this->actor);

        $this->assertSame(EstadoSolicitud::Pendiente, $solicitud->fresh()->estado);
        $this->assertSame(OrigenSolicitud::Interno, $solicitud->fresh()->origen);
        $this->assertMatchesRegularExpression('/^REQ-\d{6}$/', $solicitud->codigo);
        $this->assertSame($this->actor->id, $solicitud->creado_por);
        $this->assertSame($cliente->id, $solicitud->cliente_id);
        $this->assertSame(1, $solicitud->detalles()->count());
        $this->assertDatabaseHas('registros_auditoria', [
            'accion' => 'solicitud_alquiler.creada', 'entidad_id' => $solicitud->id, 'usuario_id' => $this->actor->id,
        ]);
    }

    public function test_ca091_registrar_la_solicitud_no_bloquea_el_periodo_del_equipo(): void
    {
        $equipo = Equipo::factory()->create();

        $this->servicio->crear($this->datosSolicitud([['equipo_id' => $equipo->id]]), $this->actor);
        $this->servicio->crear($this->datosSolicitud([['equipo_id' => $equipo->id]]), $this->actor);

        $this->assertSame(2, SolicitudAlquiler::query()->count());
        $this->assertDatabaseCount('bloqueos_disponibilidad', 0);
    }

    public function test_ca093_guarda_los_items_por_equipo_y_por_categoria_con_cantidad(): void
    {
        $equipo = Equipo::factory()->create();
        $categoria = CategoriaEquipo::factory()->create();
        Equipo::factory()->count(3)->create(['categoria_id' => $categoria->id]);

        $solicitud = $this->servicio->crear($this->datosSolicitud([
            ['equipo_id' => $equipo->id],
            ['categoria_id' => $categoria->id, 'cantidad' => 2],
        ]), $this->actor);

        $detalles = $solicitud->detalles()->orderBy('id')->get();

        $this->assertCount(2, $detalles);
        $this->assertSame($equipo->id, $detalles[0]->equipo_id);
        $this->assertSame([$categoria->id, 2], [$detalles[1]->categoria_id, $detalles[1]->cantidad]);
    }

    public function test_ca092_un_equipo_no_disponible_se_rechaza_con_409_y_el_motivo_por_equipo(): void
    {
        $equipo = Equipo::factory()->create(['codigo' => 'EXC-001']);
        $this->bloquear($equipo, '2026-12-12', '2026-12-14', 'reserva');

        $datos = $this->assertViolacion(
            fn () => $this->servicio->crear($this->datosSolicitud([['equipo_id' => $equipo->id]]), $this->actor),
            'EQUIPO_NO_DISPONIBLE',
            409,
        );

        $this->assertSame('EXC-001', $datos['indisponible'][0]['codigo']);
        $this->assertSame('RESERVADO', $datos['indisponible'][0]['motivos'][0]['codigo']);
        $this->assertDatabaseCount('solicitudes_alquiler', 0);
    }

    public function test_ca092_informa_cada_equipo_no_disponible_con_su_propio_motivo(): void
    {
        $libre = Equipo::factory()->create();
        $inactivo = Equipo::factory()->inactivo()->create(['codigo' => 'INA-001']);
        $enTaller = Equipo::factory()->enMantenimiento()->create(['codigo' => 'MAN-001']);

        $datos = $this->assertViolacion(
            fn () => $this->servicio->crear($this->datosSolicitud([
                ['equipo_id' => $libre->id], ['equipo_id' => $inactivo->id], ['equipo_id' => $enTaller->id],
            ]), $this->actor),
            'EQUIPO_NO_DISPONIBLE',
            409,
        );

        $motivos = collect($datos['indisponible'])->mapWithKeys(fn ($fila) => [$fila['codigo'] => $fila['motivos'][0]['codigo']])->all();

        $this->assertSame(['INA-001' => 'INACTIVO', 'MAN-001' => 'MANTENIMIENTO'], $motivos);
    }

    public function test_ca093_una_categoria_con_equipos_disponibles_suficientes_se_acepta(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        Equipo::factory()->count(3)->create(['categoria_id' => $categoria->id]);

        $solicitud = $this->servicio->crear(
            $this->datosSolicitud([['categoria_id' => $categoria->id, 'cantidad' => 3]]),
            $this->actor,
        );

        $this->assertSame(EstadoSolicitud::Pendiente, $solicitud->fresh()->estado);
    }

    public function test_ca093_una_categoria_sin_equipos_suficientes_se_rechaza_informando_lo_pedido_y_lo_disponible(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        $equipos = Equipo::factory()->count(3)->create(['categoria_id' => $categoria->id]);
        $this->bloquear($equipos[0], '2026-12-12', '2026-12-14', 'reserva');

        $datos = $this->assertViolacion(
            fn () => $this->servicio->crear($this->datosSolicitud([['categoria_id' => $categoria->id, 'cantidad' => 3]]), $this->actor),
            'EQUIPO_NO_DISPONIBLE',
            409,
        );

        $this->assertSame([3, 2], [$datos['indisponible'][0]['solicitado'], $datos['indisponible'][0]['disponible']]);
        $this->assertSame('INSUFFICIENT_STOCK', $datos['indisponible'][0]['motivos'][0]['codigo']);
    }

    public function test_ca093_una_categoria_desactivada_no_se_puede_solicitar(): void
    {
        $categoria = CategoriaEquipo::factory()->inactivo()->create();

        $this->assertValidacion(
            fn () => $this->servicio->crear($this->datosSolicitud([['categoria_id' => $categoria->id, 'cantidad' => 1]]), $this->actor),
            'detalles',
        );
    }

    public function test_ca094_un_cliente_desactivado_se_rechaza(): void
    {
        $inactivo = Cliente::factory()->inactivo()->create();
        $equipo = Equipo::factory()->create();

        $this->assertValidacion(
            fn () => $this->servicio->crear($this->datosSolicitud([['equipo_id' => $equipo->id]], $inactivo), $this->actor),
            'cliente_id',
        );

        $this->assertDatabaseCount('solicitudes_alquiler', 0);
    }

    public function test_ca094_una_fecha_inicial_anterior_a_hoy_se_rechaza(): void
    {
        $equipo = Equipo::factory()->create();

        $this->assertValidacion(
            fn () => $this->servicio->crear(
                $this->datosSolicitud([['equipo_id' => $equipo->id]], null, ['inicio_solicitado' => '2026-10-31', 'fin_solicitado' => '2026-11-05']),
                $this->actor,
            ),
            'inicio_solicitado',
        );
    }

    public function test_ca094_sin_cliente_ni_datos_de_prospecto_se_rechaza(): void
    {
        $equipo = Equipo::factory()->create();

        $this->assertValidacion(
            fn () => $this->servicio->crear($this->datosSolicitud([['equipo_id' => $equipo->id]], null, ['cliente_id' => null]), $this->actor),
            'cliente_id',
        );
    }

    public function test_ca091_una_solicitud_del_asistente_guarda_los_datos_del_prospecto_y_es_idempotente(): void
    {
        $equipo = Equipo::factory()->create();
        $asistente = $this->asistente();
        $datos = [
            'cliente_id' => null,
            'prospecto_nombre' => 'Cliente Prospecto',
            'prospecto_telefono' => '987654321',
            'inicio_solicitado' => '2026-12-10',
            'fin_solicitado' => '2026-12-15',
            'detalles' => [['equipo_id' => $equipo->id]],
        ];

        $primera = $this->servicio->crear($datos, $asistente, OrigenSolicitud::Asistente, 'clave-1');
        $segunda = $this->servicio->crear($datos, $asistente, OrigenSolicitud::Asistente, 'clave-1');

        $this->assertSame($primera->id, $segunda->id);
        $this->assertSame(1, SolicitudAlquiler::query()->count());
        $this->assertSame(OrigenSolicitud::Asistente, $primera->fresh()->origen);
        $this->assertNull($primera->cliente_id);
        $this->assertSame('Cliente Prospecto', $primera->prospecto_nombre);
    }

    public function test_ca091_si_falla_la_auditoria_no_queda_ninguna_solicitud(): void
    {
        $this->app->bind(ServicioAuditoria::class, ServicioAuditoriaFallida::class);
        $servicio = $this->app->make(ServicioSolicitudAlquiler::class);
        $equipo = Equipo::factory()->create();

        try {
            $servicio->crear($this->datosSolicitud([['equipo_id' => $equipo->id]]), $this->actor);

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertDatabaseCount('solicitudes_alquiler', 0);
            $this->assertDatabaseCount('detalles_solicitudes_alquiler', 0);
        }
    }

    public function test_ca100_ca101_modifica_una_solicitud_pendiente_y_audita_lo_anterior_y_lo_nuevo(): void
    {
        $original = Equipo::factory()->create();
        $nuevo = Equipo::factory()->create();
        $solicitud = $this->crearSolicitud([$original]);
        $editor = $this->administrador();

        $this->servicio->actualizar($solicitud, $this->datosSolicitud(
            [['equipo_id' => $nuevo->id]],
            $solicitud->cliente,
            ['inicio_solicitado' => '2026-12-20', 'fin_solicitado' => '2026-12-25', 'notas' => 'Cambio de fechas'],
        ), $editor);

        $this->assertSame('2026-12-20', $solicitud->fresh()->inicio_solicitado->toDateString());
        $this->assertSame([$nuevo->id], $solicitud->detalles()->pluck('equipo_id')->all());
        $this->assertSame($editor->id, $solicitud->fresh()->actualizado_por);

        $registro = RegistroAuditoria::query()->where('accion', 'solicitud_alquiler.actualizada')->firstOrFail();
        $this->assertSame('Cambio de fechas', $registro->valores_nuevos['notas']);
        $this->assertEquals([['equipo_id' => $original->id]], $registro->valores_anteriores['detalles']);
        $this->assertEquals([['equipo_id' => $nuevo->id]], $registro->valores_nuevos['detalles']);
    }

    public function test_ca100_guardar_sin_cambios_no_audita_ni_registra_editor(): void
    {
        $equipo = Equipo::factory()->create();
        $solicitud = $this->crearSolicitud([$equipo]);

        $this->servicio->actualizar($solicitud, $this->datosSolicitud([['equipo_id' => $equipo->id]], $solicitud->cliente), $this->actor);

        $this->assertDatabaseMissing('registros_auditoria', ['accion' => 'solicitud_alquiler.actualizada']);
        $this->assertNull($solicitud->fresh()->actualizado_por);
    }

    public static function estadosNoModificables(): array
    {
        return [
            'aprobada' => ['aprobada'],
            'rechazada' => ['rechazada'],
            'cancelada' => ['cancelado'],
        ];
    }

    #[DataProvider('estadosNoModificables')]
    public function test_ca101_una_solicitud_que_no_esta_pendiente_no_se_puede_modificar(string $estado): void
    {
        $equipo = Equipo::factory()->create();
        $solicitud = $this->crearSolicitud([$equipo], $estado);

        $this->assertViolacion(
            fn () => $this->servicio->actualizar($solicitud, $this->datosSolicitud([['equipo_id' => $equipo->id]], $solicitud->cliente, ['notas' => 'Intento']), $this->actor),
            'SOLICITUD_NO_EDITABLE',
            422,
        );

        $this->assertNull($solicitud->fresh()->notas);
    }

    public function test_ca101_al_modificar_se_revalida_la_disponibilidad_y_no_cambia_nada_si_falla(): void
    {
        $original = Equipo::factory()->create();
        $ocupado = Equipo::factory()->create();
        $this->bloquear($ocupado, '2026-12-12', '2026-12-14', 'reserva');
        $solicitud = $this->crearSolicitud([$original]);

        $this->assertViolacion(
            fn () => $this->servicio->actualizar($solicitud, $this->datosSolicitud([['equipo_id' => $ocupado->id]], $solicitud->cliente), $this->actor),
            'EQUIPO_NO_DISPONIBLE',
            409,
        );

        $this->assertSame([$original->id], $solicitud->detalles()->pluck('equipo_id')->all());
    }

    public function test_ca095_aprueba_una_solicitud_pendiente_y_registra_quien_y_cuando(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()]);
        $aprobador = $this->administrador();

        $aprobada = $this->servicio->aprobar($solicitud, $aprobador);

        $this->assertSame(EstadoSolicitud::Aprobada, $aprobada->fresh()->estado);
        $this->assertSame($aprobador->id, $aprobada->decidido_por);
        $this->assertNotNull($aprobada->fresh()->decidido_en);
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'solicitud_alquiler.aprobada', 'entidad_id' => $solicitud->id]);
    }

    public function test_ca095_al_aprobar_revalida_la_disponibilidad_y_la_solicitud_sigue_pendiente_si_falla(): void
    {
        $equipo = Equipo::factory()->create();
        $solicitud = $this->crearSolicitud([$equipo]);
        $this->bloquear($equipo, '2026-12-12', '2026-12-14', 'reserva');

        $this->assertViolacion(fn () => $this->servicio->aprobar($solicitud, $this->administrador()), 'EQUIPO_NO_DISPONIBLE', 409);

        $this->assertSame(EstadoSolicitud::Pendiente, $solicitud->fresh()->estado);
        $this->assertNull($solicitud->fresh()->decidido_por);
    }

    public function test_ca095_al_aprobar_una_solicitud_por_categoria_exige_equipos_suficientes(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        $equipos = Equipo::factory()->count(2)->create(['categoria_id' => $categoria->id]);
        $solicitud = $this->crearSolicitud([]);
        $solicitud->detalles()->create(['categoria_id' => $categoria->id, 'cantidad' => 2]);
        $this->bloquear($equipos[0], '2026-12-12', '2026-12-14', 'reserva');

        $this->assertViolacion(fn () => $this->servicio->aprobar($solicitud, $this->administrador()), 'EQUIPO_NO_DISPONIBLE', 409);
    }

    public function test_ca096_rechaza_con_motivo_y_registra_quien_y_cuando(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()]);
        $decisor = $this->administrador();

        $rechazada = $this->servicio->rechazar($solicitud, '  Sin disponibilidad en el periodo  ', $decisor);

        $this->assertSame(EstadoSolicitud::Rechazada, $rechazada->fresh()->estado);
        $this->assertSame('Sin disponibilidad en el periodo', $rechazada->fresh()->motivo_decision);
        $this->assertSame($decisor->id, $rechazada->decidido_por);
    }

    public function test_ca096_rechazar_sin_motivo_se_rechaza(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()]);

        $this->assertValidacion(fn () => $this->servicio->rechazar($solicitud, '   ', $this->administrador()), 'motivo');

        $this->assertSame(EstadoSolicitud::Pendiente, $solicitud->fresh()->estado);
    }

    public function test_ca097_cancela_una_solicitud_pendiente_con_o_sin_motivo(): void
    {
        $conMotivo = $this->crearSolicitud([Equipo::factory()->create()]);
        $sinMotivo = $this->crearSolicitud([Equipo::factory()->create()]);

        $this->servicio->cancelar($conMotivo, 'El cliente ya no lo necesita', $this->actor);
        $this->servicio->cancelar($sinMotivo, null, $this->actor);

        $this->assertSame(EstadoSolicitud::Cancelado, $conMotivo->fresh()->estado);
        $this->assertSame('El cliente ya no lo necesita', $conMotivo->fresh()->motivo_decision);
        $this->assertSame(EstadoSolicitud::Cancelado, $sinMotivo->fresh()->estado);
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'solicitud_alquiler.cancelada', 'entidad_id' => $sinMotivo->id]);
    }

    public function test_ca097_cancela_una_solicitud_aprobada_sin_reserva(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()], 'aprobada');

        $this->servicio->cancelar($solicitud, null, $this->actor);

        $this->assertSame(EstadoSolicitud::Cancelado, $solicitud->fresh()->estado);
    }

    public function test_ca097_no_cancela_una_solicitud_aprobada_con_reserva_vigente(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()], 'aprobada');
        Reserva::factory()->paraSolicitud($solicitud)->create();

        $this->assertViolacion(fn () => $this->servicio->cancelar($solicitud, null, $this->actor), 'SOLICITUD_TIENE_RESERVA_ACTIVA', 409);

        $this->assertSame(EstadoSolicitud::Aprobada, $solicitud->fresh()->estado);
    }

    public function test_ca097_si_la_reserva_ya_fue_cancelada_la_solicitud_si_se_puede_cancelar(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()], 'aprobada');
        Reserva::factory()->cancelado()->paraSolicitud($solicitud)->create();

        $this->servicio->cancelar($solicitud, null, $this->actor);

        $this->assertSame(EstadoSolicitud::Cancelado, $solicitud->fresh()->estado);
    }

    public static function transicionesInvalidas(): array
    {
        return [
            'aprobar una rechazada' => ['rechazada', 'aprobar'],
            'aprobar una cancelada' => ['cancelado', 'aprobar'],
            'aprobar una aprobada' => ['aprobada', 'aprobar'],
            'rechazar una aprobada' => ['aprobada', 'rechazar'],
            'rechazar una cancelada' => ['cancelado', 'rechazar'],
            'cancelar una rechazada' => ['rechazada', 'cancelar'],
            'cancelar una cancelada' => ['cancelado', 'cancelar'],
        ];
    }

    #[DataProvider('transicionesInvalidas')]
    public function test_ca098_las_transiciones_invalidas_se_rechazan_y_el_estado_no_cambia(string $estado, string $accion): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()], $estado);
        $administracion = $this->administrador();

        $this->assertViolacion(function () use ($solicitud, $accion, $administracion) {
            match ($accion) {
                'aprobar' => $this->servicio->aprobar($solicitud, $administracion),
                'rechazar' => $this->servicio->rechazar($solicitud, 'Motivo', $administracion),
                'cancelar' => $this->servicio->cancelar($solicitud, null, $administracion),
            };
        }, 'TRANSICION_SOLICITUD_INVALIDA', 422);

        $this->assertSame($estado, $solicitud->fresh()->estado->value);
    }

    public function test_ca098_la_aprobacion_es_atomica_si_falla_la_auditoria(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()]);

        $this->app->bind(ServicioAuditoria::class, ServicioAuditoriaFallida::class);
        $servicio = $this->app->make(ServicioSolicitudAlquiler::class);

        try {
            $servicio->aprobar($solicitud, $this->administrador());

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertSame(EstadoSolicitud::Pendiente, $solicitud->fresh()->estado);
        }
    }
}
