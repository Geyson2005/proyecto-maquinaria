<?php

namespace Tests\Feature\Services\Equipment;

use App\Enums\EstadoEquipo;
use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Equipo;
use App\Models\HistorialEstadoEquipo;
use App\Models\RegistroAuditoria;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Equipment\ServicioEquipoEstado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\InteractuaConEquipos;
use Tests\Support\ServicioAuditoriaFallida;
use Tests\TestCase;

#[CoversClass(ServicioEquipoEstado::class)]
class EquipoEstadoServicioTest extends TestCase
{
    use InteractuaConEquipos;
    use RefreshDatabase;

    private ServicioEquipoEstado $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-12');
        $this->servicio = $this->app->make(ServicioEquipoEstado::class);
    }

    private function assertViolacion(callable $accion, string $codigo): void
    {
        try {
            $accion();

            $this->fail('La operación debía rechazarse.');
        } catch (ExcepcionReglaNegocio $e) {
            $this->assertSame($codigo, $e->render()->getData(true)['codigo']);
        }
    }

    public function test_ca075_registra_la_entrada_inicial_sin_estado_de_origen(): void
    {
        $administracion = $this->administrador();

        $registro = $this->servicio->registrarInicial(Equipo::factory()->create(), $administracion);
        $personalizado = $this->servicio->registrarInicial(Equipo::factory()->create(), $administracion, 'Carga masiva');

        $this->assertNull($registro->estado_anterior);
        $this->assertSame(EstadoEquipo::Disponible, $registro->estado_nuevo);
        $this->assertSame('Registro inicial del equipo', $registro->motivo);
        $this->assertSame($administracion->id, $registro->cambiado_por);
        $this->assertSame('Carga masiva', $personalizado->motivo);
    }

    public static function transicionesManualesValidas(): array
    {
        return [
            'disponible a mantenimiento' => ['disponible', 'mantenimiento'],
            'disponible a inactivo' => ['disponible', 'inactivo'],
            'mantenimiento a disponible' => ['mantenimiento', 'disponible'],
            'mantenimiento a inactivo' => ['mantenimiento', 'inactivo'],
            'dañado a inactivo' => ['danado', 'inactivo'],
            'inactivo a disponible' => ['inactivo', 'disponible'],
        ];
    }

    #[DataProvider('transicionesManualesValidas')]
    public function test_ca069_aplica_la_transicion_manual_valida_y_la_registra(string $inicial, string $destino): void
    {
        $equipo = Equipo::factory()->create(['estado' => $inicial]);

        $resultado = $this->servicio->cambiarEstado($equipo, EstadoEquipo::from($destino), 'Motivo de prueba', $this->administrador());

        $this->assertSame($destino, $resultado->estado->value);
        $this->assertSame($destino, $equipo->fresh()->estado->value);

        $registro = HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->sole();
        $this->assertSame($inicial, $registro->estado_anterior->value);
        $this->assertSame($destino, $registro->estado_nuevo->value);
    }

    public static function transicionesDelSistemaValidas(): array
    {
        return [
            'disponible a alquilado (entrega)' => ['disponible', 'alquilado'],
            'alquilado a disponible (devolución en buen estado)' => ['alquilado', 'disponible'],
            'alquilado a dañado (devolución con daño)' => ['alquilado', 'danado'],
            'alquilado a mantenimiento (devolución que requiere mantenimiento)' => ['alquilado', 'mantenimiento'],
            'dañado a mantenimiento (mantenimiento correctivo)' => ['danado', 'mantenimiento'],
        ];
    }

    #[DataProvider('transicionesDelSistemaValidas')]
    public function test_ca069_aplica_la_transicion_del_sistema_y_guarda_la_operacion_que_la_origino(string $inicial, string $destino): void
    {
        $equipo = Equipo::factory()->create(['estado' => $inicial]);

        $this->servicio->cambiarEstado($equipo, EstadoEquipo::from($destino), null, $this->administrador(), manual: false, contextoTipo: 'alquiler', contextoId: 77);

        $this->assertSame($destino, $equipo->fresh()->estado->value);

        $registro = HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->sole();
        $this->assertSame('alquiler', $registro->tipo_contexto);
        $this->assertSame(77, $registro->contexto_id);
    }

    public static function transicionesManualesInvalidas(): array
    {
        return [
            'dañado a disponible sin mantenimiento' => ['danado', 'disponible'],
            'dañado a mantenimiento (lo hace el flujo de mantenimiento)' => ['danado', 'mantenimiento'],
            'alquilado a inactivo' => ['alquilado', 'inactivo'],
            'alquilado a disponible (lo hace la devolución)' => ['alquilado', 'disponible'],
            'alquilado a mantenimiento (lo hace la devolución)' => ['alquilado', 'mantenimiento'],
            'disponible a disponible' => ['disponible', 'disponible'],
            'inactivo a mantenimiento' => ['inactivo', 'mantenimiento'],
            'inactivo a inactivo' => ['inactivo', 'inactivo'],
            'mantenimiento a mantenimiento' => ['mantenimiento', 'mantenimiento'],
        ];
    }

    #[DataProvider('transicionesManualesInvalidas')]
    public function test_ca070_rechaza_la_transicion_manual_invalida_y_el_estado_no_cambia(string $inicial, string $destino): void
    {
        $equipo = Equipo::factory()->create(['estado' => $inicial]);

        $this->assertViolacion(
            fn () => $this->servicio->cambiarEstado($equipo, EstadoEquipo::from($destino), 'Motivo de prueba', $this->administrador()),
            'TRANSICION_ESTADO_INVALIDA',
        );

        $this->assertSame($inicial, $equipo->fresh()->estado->value);
        $this->assertSame(0, HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->count());
        $this->assertDatabaseMissing('registros_auditoria', ['accion' => 'equipo.estado_cambiado']);
    }

    public static function transicionesProhibidasParaElSistema(): array
    {
        return [
            'dañado a disponible directo' => ['danado', 'disponible'],
            'alquilado a inactivo' => ['alquilado', 'inactivo'],
            'inactivo a alquilado' => ['inactivo', 'alquilado'],
            'mantenimiento a alquilado' => ['mantenimiento', 'alquilado'],
            'dañado a alquilado' => ['danado', 'alquilado'],
        ];
    }

    #[DataProvider('transicionesProhibidasParaElSistema')]
    public function test_ca070_las_transiciones_prohibidas_tambien_lo_son_para_los_flujos_del_sistema(string $inicial, string $destino): void
    {
        $equipo = Equipo::factory()->create(['estado' => $inicial]);

        $this->assertViolacion(
            fn () => $this->servicio->cambiarEstado($equipo, EstadoEquipo::from($destino), null, $this->administrador(), manual: false),
            'TRANSICION_ESTADO_INVALIDA',
        );

        $this->assertSame($inicial, $equipo->fresh()->estado->value);
    }

    public static function destinosQueExigenMotivo(): array
    {
        return [
            'mantenimiento' => ['mantenimiento'],
            'inactivo' => ['inactivo'],
        ];
    }

    #[DataProvider('destinosQueExigenMotivo')]
    public function test_ca076_pasar_a_mantenimiento_o_inactivo_exige_el_motivo(string $destino): void
    {
        $equipo = Equipo::factory()->create();

        try {
            $this->servicio->cambiarEstado($equipo, EstadoEquipo::from($destino), null, $this->administrador());

            $this->fail('Debía exigirse el motivo.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('motivo', $e->errors());
        }

        $this->assertSame('disponible', $equipo->fresh()->estado->value);
    }

    public function test_ca076_un_motivo_formado_solo_por_espacios_se_considera_vacio(): void
    {
        $equipo = Equipo::factory()->create();

        $this->expectException(ValidationException::class);

        $this->servicio->cambiarEstado($equipo, EstadoEquipo::Mantenimiento, '     ', $this->administrador());
    }

    public function test_ca076_un_flujo_del_sistema_no_exige_motivo(): void
    {
        $equipo = Equipo::factory()->alquilado()->create();

        $this->servicio->cambiarEstado($equipo, EstadoEquipo::Mantenimiento, null, $this->administrador(), manual: false);

        $this->assertSame('mantenimiento', $equipo->fresh()->estado->value);
        $this->assertNull(HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->sole()->motivo);
    }

    public function test_ca075_guarda_estado_anterior_nuevo_usuario_fecha_y_motivo(): void
    {
        $administracion = $this->administrador();
        $equipo = Equipo::factory()->create();

        $this->servicio->cambiarEstado($equipo, EstadoEquipo::Mantenimiento, '  Cambio de aceite  ', $administracion);

        $registro = HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->sole();

        $this->assertSame(EstadoEquipo::Disponible, $registro->estado_anterior);
        $this->assertSame(EstadoEquipo::Mantenimiento, $registro->estado_nuevo);
        $this->assertSame($administracion->id, $registro->cambiado_por);
        $this->assertSame('Cambio de aceite', $registro->motivo);
        $this->assertSame('2026-11-12', $registro->created_at->toDateString());
    }

    public function test_ca075_audita_el_cambio_con_los_valores_anterior_y_nuevo_y_el_motivo(): void
    {
        $equipo = Equipo::factory()->create();

        $this->servicio->cambiarEstado($equipo, EstadoEquipo::Mantenimiento, 'Cambio de aceite', $this->administrador());

        $registro = RegistroAuditoria::query()->where('accion', 'equipo.estado_cambiado')->firstOrFail();

        $this->assertSame('disponible', $registro->valores_anteriores['estado']);
        $this->assertSame('mantenimiento', $registro->valores_nuevos['estado']);
        $this->assertSame('Cambio de aceite', $registro->valores_nuevos['motivo']);
    }

    public function test_ca065_un_equipo_con_compromisos_vigentes_no_pasa_a_inactivo(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'reserva');

        $this->assertViolacion(
            fn () => $this->servicio->cambiarEstado($equipo, EstadoEquipo::Inactivo, 'Baja del inventario', $this->administrador()),
            'EQUIPO_TIENE_COMPROMISOS',
        );

        $this->assertSame('disponible', $equipo->fresh()->estado->value);
        $this->assertSame(0, HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->count());
    }

    public function test_ca064_los_compromisos_terminados_liberados_o_de_mantenimiento_no_impiden_pasar_a_inactivo(): void
    {
        $terminada = Equipo::factory()->create();
        $this->bloquear($terminada, '2026-10-01', '2026-10-05');

        $liberada = Equipo::factory()->create();
        $this->bloquear($liberada, '2026-11-10', '2026-11-15', 'reserva', liberado: true);

        $mantenimiento = Equipo::factory()->create();
        $this->bloquear($mantenimiento, '2026-11-10', '2026-11-15', 'mantenimiento');

        foreach ([$terminada, $liberada, $mantenimiento] as $equipo) {
            $this->servicio->cambiarEstado($equipo, EstadoEquipo::Inactivo, 'Baja del inventario', $this->administrador());

            $this->assertSame('inactivo', $equipo->fresh()->estado->value);
        }
    }

    public function test_ca075_el_usuario_que_cambia_el_estado_queda_como_ultimo_editor(): void
    {
        $administracion = $this->administrador();
        $equipo = Equipo::factory()->create();

        $this->servicio->cambiarEstado($equipo, EstadoEquipo::Mantenimiento, 'Revisión', $administracion);

        $this->assertSame($administracion->id, $equipo->fresh()->actualizado_por);
    }

    public function test_ca075_el_cambio_es_atomico_si_falla_la_auditoria(): void
    {
        $equipo = Equipo::factory()->create();

        $this->app->bind(ServicioAuditoria::class, ServicioAuditoriaFallida::class);
        $servicio = $this->app->make(ServicioEquipoEstado::class);

        try {
            $servicio->cambiarEstado($equipo, EstadoEquipo::Mantenimiento, 'Revisión', $this->administrador());

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertSame('disponible', $equipo->fresh()->estado->value);
            $this->assertSame(0, HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->count());
        }
    }
}
