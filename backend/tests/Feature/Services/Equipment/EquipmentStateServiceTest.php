<?php

namespace Tests\Feature\Services\Equipment;

use App\Enums\EquipmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\AuditLog;
use App\Models\Equipment;
use App\Models\EquipmentStatusHistory;
use App\Services\Audit\AuditService;
use App\Services\Equipment\EquipmentStateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\FailingAuditService;
use Tests\Support\InteractsWithEquipment;
use Tests\TestCase;


#[CoversClass(EquipmentStateService::class)]
class EquipmentStateServiceTest extends TestCase
{
    use InteractsWithEquipment;
    use RefreshDatabase;

    private EquipmentStateService $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-12');
        $this->servicio = $this->app->make(EquipmentStateService::class);
    }

    private function assertViolacion(callable $accion, string $codigo): void
    {
        try {
            $accion();

            $this->fail('La operación debía rechazarse.');
        } catch (BusinessRuleException $e) {
            $this->assertSame($codigo, $e->render()->getData(true)['code']);
        }
    }

    public function test_ca075_registra_la_entrada_inicial_sin_estado_de_origen(): void
    {
        $admin = $this->admin();

        $registro = $this->servicio->recordInitial(Equipment::factory()->create(), $admin);
        $personalizado = $this->servicio->recordInitial(Equipment::factory()->create(), $admin, 'Carga masiva');

        $this->assertNull($registro->from_status);
        $this->assertSame(EquipmentStatus::Available, $registro->to_status);
        $this->assertSame('Registro inicial del equipo', $registro->reason);
        $this->assertSame($admin->id, $registro->changed_by);
        $this->assertSame('Carga masiva', $personalizado->reason);
    }

    
    public static function transicionesManualesValidas(): array
    {
        return [
            'disponible a mantenimiento' => ['available', 'maintenance'],
            'disponible a inactivo' => ['available', 'inactive'],
            'mantenimiento a disponible' => ['maintenance', 'available'],
            'mantenimiento a inactivo' => ['maintenance', 'inactive'],
            'dañado a inactivo' => ['damaged', 'inactive'],
            'inactivo a disponible' => ['inactive', 'available'],
        ];
    }

    #[DataProvider('transicionesManualesValidas')]
    public function test_ca069_aplica_la_transicion_manual_valida_y_la_registra(string $inicial, string $destino): void
    {
        $equipo = Equipment::factory()->create(['status' => $inicial]);

        $resultado = $this->servicio->transition($equipo, EquipmentStatus::from($destino), 'Motivo de prueba', $this->admin());

        $this->assertSame($destino, $resultado->status->value);
        $this->assertSame($destino, $equipo->fresh()->status->value);

        $registro = EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->sole();
        $this->assertSame($inicial, $registro->from_status->value);
        $this->assertSame($destino, $registro->to_status->value);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function transicionesDelSistemaValidas(): array
    {
        return [
            'disponible a alquilado (entrega)' => ['available', 'rented'],
            'alquilado a disponible (devolución en buen estado)' => ['rented', 'available'],
            'alquilado a dañado (devolución con daño)' => ['rented', 'damaged'],
            'alquilado a mantenimiento (devolución que requiere mantenimiento)' => ['rented', 'maintenance'],
            'dañado a mantenimiento (mantenimiento correctivo)' => ['damaged', 'maintenance'],
        ];
    }

    #[DataProvider('transicionesDelSistemaValidas')]
    public function test_ca069_aplica_la_transicion_del_sistema_y_guarda_la_operacion_que_la_origino(string $inicial, string $destino): void
    {
        $equipo = Equipment::factory()->create(['status' => $inicial]);

        $this->servicio->transition($equipo, EquipmentStatus::from($destino), null, $this->admin(), manual: false, contextType: 'rental', contextId: 77);

        $this->assertSame($destino, $equipo->fresh()->status->value);

        $registro = EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->sole();
        $this->assertSame('rental', $registro->context_type);
        $this->assertSame(77, $registro->context_id);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function transicionesManualesInvalidas(): array
    {
        return [
            'dañado a disponible sin mantenimiento' => ['damaged', 'available'],
            'dañado a mantenimiento (lo hace el flujo de mantenimiento)' => ['damaged', 'maintenance'],
            'alquilado a inactivo' => ['rented', 'inactive'],
            'alquilado a disponible (lo hace la devolución)' => ['rented', 'available'],
            'alquilado a mantenimiento (lo hace la devolución)' => ['rented', 'maintenance'],
            'disponible a disponible' => ['available', 'available'],
            'inactivo a mantenimiento' => ['inactive', 'maintenance'],
            'inactivo a inactivo' => ['inactive', 'inactive'],
            'mantenimiento a mantenimiento' => ['maintenance', 'maintenance'],
        ];
    }

    #[DataProvider('transicionesManualesInvalidas')]
    public function test_ca070_rechaza_la_transicion_manual_invalida_y_el_estado_no_cambia(string $inicial, string $destino): void
    {
        $equipo = Equipment::factory()->create(['status' => $inicial]);

        $this->assertViolacion(
            fn () => $this->servicio->transition($equipo, EquipmentStatus::from($destino), 'Motivo de prueba', $this->admin()),
            'INVALID_STATE_TRANSITION',
        );

        $this->assertSame($inicial, $equipo->fresh()->status->value);
        $this->assertSame(0, EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->count());
        $this->assertDatabaseMissing('audit_logs', ['action' => 'equipment.status_changed']);
    }

    
    public static function transicionesProhibidasParaElSistema(): array
    {
        return [
            'dañado a disponible directo' => ['damaged', 'available'],
            'alquilado a inactivo' => ['rented', 'inactive'],
            'inactivo a alquilado' => ['inactive', 'rented'],
            'mantenimiento a alquilado' => ['maintenance', 'rented'],
            'dañado a alquilado' => ['damaged', 'rented'],
        ];
    }

    #[DataProvider('transicionesProhibidasParaElSistema')]
    public function test_ca070_las_transiciones_prohibidas_tambien_lo_son_para_los_flujos_del_sistema(string $inicial, string $destino): void
    {
        $equipo = Equipment::factory()->create(['status' => $inicial]);

        $this->assertViolacion(
            fn () => $this->servicio->transition($equipo, EquipmentStatus::from($destino), null, $this->admin(), manual: false),
            'INVALID_STATE_TRANSITION',
        );

        $this->assertSame($inicial, $equipo->fresh()->status->value);
    }

    
    public static function destinosQueExigenMotivo(): array
    {
        return [
            'mantenimiento' => ['maintenance'],
            'inactivo' => ['inactive'],
        ];
    }

    #[DataProvider('destinosQueExigenMotivo')]
    public function test_ca076_pasar_a_mantenimiento_o_inactivo_exige_el_motivo(string $destino): void
    {
        $equipo = Equipment::factory()->create();

        try {
            $this->servicio->transition($equipo, EquipmentStatus::from($destino), null, $this->admin());

            $this->fail('Debía exigirse el motivo.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reason', $e->errors());
        }

        $this->assertSame('available', $equipo->fresh()->status->value);
    }

    public function test_ca076_un_motivo_formado_solo_por_espacios_se_considera_vacio(): void
    {
        $equipo = Equipment::factory()->create();

        $this->expectException(ValidationException::class);

        $this->servicio->transition($equipo, EquipmentStatus::Maintenance, '     ', $this->admin());
    }

    public function test_ca076_un_flujo_del_sistema_no_exige_motivo(): void
    {
        $equipo = Equipment::factory()->rented()->create();

        $this->servicio->transition($equipo, EquipmentStatus::Maintenance, null, $this->admin(), manual: false);

        $this->assertSame('maintenance', $equipo->fresh()->status->value);
        $this->assertNull(EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->sole()->reason);
    }

    public function test_ca075_guarda_estado_anterior_nuevo_usuario_fecha_y_motivo(): void
    {
        $admin = $this->admin();
        $equipo = Equipment::factory()->create();

        $this->servicio->transition($equipo, EquipmentStatus::Maintenance, '  Cambio de aceite  ', $admin);

        $registro = EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->sole();

        $this->assertSame(EquipmentStatus::Available, $registro->from_status);
        $this->assertSame(EquipmentStatus::Maintenance, $registro->to_status);
        $this->assertSame($admin->id, $registro->changed_by);
        $this->assertSame('Cambio de aceite', $registro->reason);
        $this->assertSame('2026-11-12', $registro->created_at->toDateString());
    }

    public function test_ca075_audita_el_cambio_con_los_valores_anterior_y_nuevo_y_el_motivo(): void
    {
        $equipo = Equipment::factory()->create();

        $this->servicio->transition($equipo, EquipmentStatus::Maintenance, 'Cambio de aceite', $this->admin());

        $registro = AuditLog::query()->where('action', 'equipment.status_changed')->firstOrFail();

        $this->assertSame('available', $registro->old_values['status']);
        $this->assertSame('maintenance', $registro->new_values['status']);
        $this->assertSame('Cambio de aceite', $registro->new_values['reason']);
    }

    public function test_ca065_un_equipo_con_compromisos_vigentes_no_pasa_a_inactivo(): void
    {
        $equipo = Equipment::factory()->create();
        $this->bloquear($equipo, '2026-11-10', '2026-11-15', 'reserva');

        $this->assertViolacion(
            fn () => $this->servicio->transition($equipo, EquipmentStatus::Inactive, 'Baja del inventario', $this->admin()),
            'EQUIPMENT_HAS_COMMITMENTS',
        );

        $this->assertSame('available', $equipo->fresh()->status->value);
        $this->assertSame(0, EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->count());
    }

    public function test_ca064_los_compromisos_terminados_liberados_o_de_mantenimiento_no_impiden_pasar_a_inactivo(): void
    {
        $terminada = Equipment::factory()->create();
        $this->bloquear($terminada, '2026-10-01', '2026-10-05');

        $liberada = Equipment::factory()->create();
        $this->bloquear($liberada, '2026-11-10', '2026-11-15', 'reserva', liberado: true);

        $mantenimiento = Equipment::factory()->create();
        $this->bloquear($mantenimiento, '2026-11-10', '2026-11-15', 'mantenimiento');

        foreach ([$terminada, $liberada, $mantenimiento] as $equipo) {
            $this->servicio->transition($equipo, EquipmentStatus::Inactive, 'Baja del inventario', $this->admin());

            $this->assertSame('inactive', $equipo->fresh()->status->value);
        }
    }

    public function test_ca075_el_usuario_que_cambia_el_estado_queda_como_ultimo_editor(): void
    {
        $admin = $this->admin();
        $equipo = Equipment::factory()->create();

        $this->servicio->transition($equipo, EquipmentStatus::Maintenance, 'Revisión', $admin);

        $this->assertSame($admin->id, $equipo->fresh()->updated_by);
    }

    public function test_ca075_el_cambio_es_atomico_si_falla_la_auditoria(): void
    {
        $equipo = Equipment::factory()->create();

        $this->app->bind(AuditService::class, FailingAuditService::class);
        $servicio = $this->app->make(EquipmentStateService::class);

        try {
            $servicio->transition($equipo, EquipmentStatus::Maintenance, 'Revisión', $this->admin());

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertSame('available', $equipo->fresh()->status->value);
            $this->assertSame(0, EquipmentStatusHistory::query()->where('equipment_id', $equipo->id)->count());
        }
    }
}