<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\SolicitudAlquilerController;
use App\Models\Equipo;
use App\Models\Reserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractuaConReservas;
use Tests\TestCase;

#[CoversClass(SolicitudAlquilerController::class)]
class AlquilerSolicitudControllerDecisionesTest extends TestCase
{
    use InteractuaConReservas;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-01');
    }

    public function test_ca095_aprueba_una_solicitud_pendiente_y_registra_quien_la_aprobo(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()]);
        $encargado = $this->encargado();

        $this->actingAs($encargado)
            ->postJson("/api/v1/solicitudes-alquiler/{$solicitud->id}/aprobar")
            ->assertOk()
            ->assertJsonPath('data.estado', 'aprobada')
            ->assertJsonPath('data.etiqueta_estado', 'Aprobada')
            ->assertJsonPath('data.responsable_decision.id', $encargado->id);

        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'solicitud_alquiler.aprobada', 'entidad_id' => $solicitud->id]);
    }

    public function test_ca095_si_ya_no_hay_disponibilidad_no_se_aprueba_y_responde_409(): void
    {
        $equipo = Equipo::factory()->create(['codigo' => 'EXC-001']);
        $solicitud = $this->crearSolicitud([$equipo]);
        $this->bloquear($equipo, '2026-12-12', '2026-12-14', 'reserva');

        $this->actingAs($this->encargado())
            ->postJson("/api/v1/solicitudes-alquiler/{$solicitud->id}/aprobar")
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'EQUIPO_NO_DISPONIBLE')
            ->assertJsonPath('indisponible.0.codigo', 'EXC-001');

        $this->assertSame('pendiente', $solicitud->fresh()->estado->value);
    }

    public function test_ca096_rechaza_con_motivo_y_lo_guarda(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()]);

        $this->actingAs($this->encargado())
            ->postJson("/api/v1/solicitudes-alquiler/{$solicitud->id}/rechazar", ['motivo' => 'Sin disponibilidad en el periodo'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'rechazada')
            ->assertJsonPath('data.motivo_decision', 'Sin disponibilidad en el periodo');
    }

    public function test_ca096_rechazar_sin_motivo_responde_422_y_la_solicitud_sigue_pendiente(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()]);
        $encargado = $this->encargado();

        $this->actingAs($encargado)
            ->postJson("/api/v1/solicitudes-alquiler/{$solicitud->id}/rechazar", [])
            ->assertStatus(422)
            ->assertJsonPath('errors.motivo.0', 'Debe indicar el motivo del rechazo.');

        $this->actingAs($encargado)
            ->postJson("/api/v1/solicitudes-alquiler/{$solicitud->id}/rechazar", ['motivo' => '   '])
            ->assertStatus(422)->assertJsonValidationErrors(['motivo']);

        $this->assertSame('pendiente', $solicitud->fresh()->estado->value);
    }

    public function test_ca097_cancela_una_solicitud_pendiente_con_o_sin_motivo(): void
    {
        $encargado = $this->encargado();
        $conMotivo = $this->crearSolicitud([Equipo::factory()->create()]);
        $sinMotivo = $this->crearSolicitud([Equipo::factory()->create()]);

        $this->actingAs($encargado)
            ->postJson("/api/v1/solicitudes-alquiler/{$conMotivo->id}/cancelar", ['motivo' => 'El cliente ya no lo necesita'])
            ->assertOk()->assertJsonPath('data.estado', 'cancelado')->assertJsonPath('data.motivo_decision', 'El cliente ya no lo necesita');

        $this->actingAs($encargado)
            ->postJson("/api/v1/solicitudes-alquiler/{$sinMotivo->id}/cancelar")
            ->assertOk()->assertJsonPath('data.estado', 'cancelado');
    }

    public function test_ca097_una_solicitud_aprobada_con_reserva_vigente_no_se_cancela(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()], 'aprobada');
        Reserva::factory()->paraSolicitud($solicitud)->create();

        $this->actingAs($this->encargado())
            ->postJson("/api/v1/solicitudes-alquiler/{$solicitud->id}/cancelar")
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'SOLICITUD_TIENE_RESERVA_ACTIVA');

        $this->assertSame('aprobada', $solicitud->fresh()->estado->value);
    }

    public static function transicionesInvalidas(): array
    {
        return [
            'aprobar una rechazada' => ['rechazada', 'aprobar', []],
            'aprobar una cancelada' => ['cancelado', 'aprobar', []],
            'aprobar una aprobada' => ['aprobada', 'aprobar', []],
            'rechazar una aprobada' => ['aprobada', 'rechazar', ['motivo' => 'Motivo']],
            'cancelar una rechazada' => ['rechazada', 'cancelar', []],
            'cancelar una cancelada' => ['cancelado', 'cancelar', []],
        ];
    }

    #[DataProvider('transicionesInvalidas')]
    public function test_ca098_una_transicion_invalida_responde_422_y_el_estado_no_cambia(string $estado, string $accion, array $cuerpo): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()], $estado);

        $this->actingAs($this->encargado())
            ->postJson("/api/v1/solicitudes-alquiler/{$solicitud->id}/{$accion}", $cuerpo)
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'TRANSICION_SOLICITUD_INVALIDA');

        $this->assertSame($estado, $solicitud->fresh()->estado->value);
    }

    public function test_ca098_el_mensaje_explica_el_origen_y_el_destino(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()], 'rechazada');

        $this->actingAs($this->encargado())
            ->postJson("/api/v1/solicitudes-alquiler/{$solicitud->id}/aprobar")
            ->assertStatus(422)
            ->assertJsonPath('message', 'No se puede cambiar la solicitud de «Rechazada» a «Aprobada».');
    }

    public function test_ca095_el_tecnico_y_el_asistente_no_deciden_solicitudes(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create()]);

        foreach ([$this->tecnico(), $this->asistente()] as $usuario) {
            $this->actingAs($usuario)->postJson("/api/v1/solicitudes-alquiler/{$solicitud->id}/aprobar")->assertForbidden();
            $this->actingAs($usuario)->postJson("/api/v1/solicitudes-alquiler/{$solicitud->id}/rechazar", ['motivo' => 'x'])->assertForbidden();
            $this->actingAs($usuario)->postJson("/api/v1/solicitudes-alquiler/{$solicitud->id}/cancelar")->assertForbidden();
        }

        $this->assertSame('pendiente', $solicitud->fresh()->estado->value);
    }
}
