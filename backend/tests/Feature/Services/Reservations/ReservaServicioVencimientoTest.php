<?php

namespace Tests\Feature\Services\Reservations;

use App\Enums\EstadoReserva;
use App\Models\BloqueoDisponibilidad;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\Reserva;
use App\Services\Reservations\ServicioReserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConReservas;
use Tests\TestCase;

#[CoversClass(ServicioReserva::class)]
class ReservaServicioVencimientoTest extends TestCase
{
    use InteractuaConReservas;
    use RefreshDatabase;

    private ServicioReserva $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-01');
        $this->servicio = $this->app->make(ServicioReserva::class);
    }

    private function reservar(?string $vence): Reserva
    {
        return $this->servicio->crearDirecto(
            $this->datosReservaDirecta(Cliente::factory()->create(), [Equipo::factory()->create()->id], ['vence_en' => $vence]),
            $this->encargado(),
        );
    }

    public function test_ca115_una_reserva_activa_con_vencimiento_cumplido_pasa_a_vencida_y_libera_la_disponibilidad(): void
    {
        $reserva = $this->reservar('2026-11-20 12:00:00');
        $this->travelTo(now()->setDate(2026, 11, 21));

        $total = $this->servicio->vencerReservas();

        $this->assertSame(1, $total);
        $this->assertSame(EstadoReserva::Vencida, $reserva->fresh()->estado);
        $this->assertSame(0, BloqueoDisponibilidad::query()->activo()->count());
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'reserva.vencida', 'entidad_id' => $reserva->id, 'usuario_id' => null]);
    }

    public function test_ca115_las_reservas_sin_vencimiento_o_con_vencimiento_futuro_no_se_tocan(): void
    {
        $sinVencimiento = $this->reservar(null);
        $futura = $this->reservar('2026-11-30 12:00:00');
        $this->travelTo(now()->setDate(2026, 11, 21));

        $this->assertSame(0, $this->servicio->vencerReservas());

        $this->assertSame(EstadoReserva::Activo, $sinVencimiento->fresh()->estado);
        $this->assertSame(EstadoReserva::Activo, $futura->fresh()->estado);
    }

    public function test_ca116_una_reserva_convertida_en_alquiler_no_se_modifica(): void
    {
        $convertida = Reserva::factory()->convertida()->create(['vence_en' => '2026-10-01 12:00:00']);

        $this->assertSame(0, $this->servicio->vencerReservas());

        $this->assertSame(EstadoReserva::Convertida, $convertida->fresh()->estado);
    }

    public function test_ca115_una_reserva_cancelada_o_ya_vencida_no_se_vuelve_a_procesar(): void
    {
        Reserva::factory()->cancelado()->create(['vence_en' => '2026-10-01 12:00:00']);
        Reserva::factory()->vencida()->create(['vence_en' => '2026-10-01 12:00:00']);

        $this->assertSame(0, $this->servicio->vencerReservas());
    }
}
