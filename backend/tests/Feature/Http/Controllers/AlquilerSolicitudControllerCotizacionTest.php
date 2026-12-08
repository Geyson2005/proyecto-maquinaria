<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\SolicitudAlquilerController;
use App\Models\Equipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConReservas;
use Tests\TestCase;

#[CoversClass(SolicitudAlquilerController::class)]
class AlquilerSolicitudControllerCotizacionTest extends TestCase
{
    use InteractuaConReservas;
    use RefreshDatabase;

    public function test_ca117_devuelve_el_importe_estimado_por_equipo_y_el_total(): void
    {
        $equipo = Equipo::factory()->create(['codigo' => 'EXC-001', 'tarifa_diaria' => 950]);
        $solicitud = $this->crearSolicitud([$equipo], 'pendiente', '2026-12-10', '2026-12-15');

        $this->actingAs($this->encargado())
            ->getJson("/api/v1/solicitudes-alquiler/{$solicitud->id}/cotizacion")
            ->assertOk()
            ->assertJsonPath('data.dias', 6)
            ->assertJsonPath('data.lineas.0.codigo', 'EXC-001')
            ->assertJsonPath('data.lineas.0.subtotal', '5700.00')
            ->assertJsonPath('data.total', '5700.00')
            ->assertJsonPath('data.completa', true);
    }

    public function test_ca118_informa_los_equipos_sin_tarifa(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create(['codigo' => 'SIN-001', 'tarifa_diaria' => null])]);

        $this->actingAs($this->encargado())
            ->getJson("/api/v1/solicitudes-alquiler/{$solicitud->id}/cotizacion")
            ->assertOk()
            ->assertJsonPath('data.completa', false)
            ->assertJsonPath('data.no_calculable.0.codigo', 'SIN-001');
    }

    public function test_ca119_ca120_el_documento_es_html_e_indica_que_no_tiene_valor_tributario(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create(['tarifa_diaria' => 100])]);

        $respuesta = $this->actingAs($this->encargado())
            ->get("/api/v1/solicitudes-alquiler/{$solicitud->id}/cotizacion/documento", ['Accept' => 'text/html'])
            ->assertOk();

        $this->assertStringContainsString('text/html', (string) $respuesta->headers->get('Content-Type'));
        $this->assertStringContainsString('cotizacion-'.$solicitud->codigo, (string) $respuesta->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Cotización preliminar, sin valor tributario', $respuesta->getContent());
    }

    public function test_ca118_el_documento_de_una_cotizacion_incompleta_responde_422(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create(['tarifa_diaria' => null])]);

        $this->actingAs($this->encargado())
            ->getJson("/api/v1/solicitudes-alquiler/{$solicitud->id}/cotizacion/documento")
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'COTIZACION_INCOMPLETA');
    }

    public function test_ca117_solo_el_administrador_y_el_encargado_cotizan(): void
    {
        $solicitud = $this->crearSolicitud([Equipo::factory()->create(['tarifa_diaria' => 100])]);

        $this->actingAs($this->administrador())->getJson("/api/v1/solicitudes-alquiler/{$solicitud->id}/cotizacion")->assertOk();
        $this->actingAs($this->tecnico())->getJson("/api/v1/solicitudes-alquiler/{$solicitud->id}/cotizacion")->assertForbidden();
        $this->actingAs($this->asistente())->getJson("/api/v1/solicitudes-alquiler/{$solicitud->id}/cotizacion/documento")->assertForbidden();
    }
}
