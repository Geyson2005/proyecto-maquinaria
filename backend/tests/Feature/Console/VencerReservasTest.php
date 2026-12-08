<?php

namespace Tests\Feature\Console;

use App\Console\Commands\VencerReservas;
use App\Enums\EstadoReserva;
use App\Models\Reserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(VencerReservas::class)]
class VencerReservasTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca115_vence_las_reservas_cumplidas_e_informa_la_cantidad(): void
    {
        $vencida = Reserva::factory()->create(['vence_en' => now()->subHour()]);
        $vigente = Reserva::factory()->create(['vence_en' => now()->addDay()]);

        $this->artisan('reservas:expire')->expectsOutput('Reservas vencidas: 1')->assertSuccessful();

        $this->assertSame(EstadoReserva::Vencida, $vencida->fresh()->estado);
        $this->assertSame(EstadoReserva::Activo, $vigente->fresh()->estado);
    }

    public function test_ca115_sin_reservas_por_vencer_informa_cero(): void
    {
        $this->artisan('reservas:expire')->expectsOutput('Reservas vencidas: 0')->assertSuccessful();
    }

    public function test_ca116_no_modifica_las_reservas_convertidas(): void
    {
        $convertida = Reserva::factory()->convertida()->create(['vence_en' => now()->subDay()]);

        $this->artisan('reservas:expire')->assertSuccessful();

        $this->assertSame(EstadoReserva::Convertida, $convertida->fresh()->estado);
    }
}
