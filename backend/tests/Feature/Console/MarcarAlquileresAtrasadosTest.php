<?php

namespace Tests\Feature\Console;

use App\Console\Commands\MarcarAlquileresAtrasados;
use App\Models\Alquiler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConAlquileres;
use Tests\TestCase;

#[CoversClass(MarcarAlquileresAtrasados::class)]
class MarcarAlquileresAtrasadosTest extends TestCase
{
    use InteractuaConAlquileres;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-12-10');
    }

    public function test_ca140_registra_los_alquileres_vencidos_e_informa_la_cantidad(): void
    {
        $vencido = Alquiler::factory()->entreFechas('2026-11-01', '2026-12-05')->activo()->create();
        $vigente = Alquiler::factory()->entreFechas('2026-11-01', '2026-12-20')->activo()->create();

        $this->artisan('alquileres:mark-atrasado')->expectsOutput('Alquileres vencidos registrados: 1')->assertSuccessful();

        $this->assertNotNull($vencido->fresh()->atraso_notificado_en);
        $this->assertNull($vigente->fresh()->atraso_notificado_en);
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'alquiler.atrasado', 'entidad_id' => $vencido->id]);
    }

    public function test_ca140_una_segunda_ejecucion_no_repite_el_registro(): void
    {
        Alquiler::factory()->entreFechas('2026-11-01', '2026-12-05')->activo()->create();

        $this->artisan('alquileres:mark-atrasado')->assertSuccessful();
        $this->artisan('alquileres:mark-atrasado')->expectsOutput('Alquileres vencidos registrados: 0')->assertSuccessful();

        $this->assertDatabaseCount('registros_auditoria', 1);
    }

    public function test_ca141_no_toca_los_alquileres_finalizados_ni_los_pendientes(): void
    {
        $finalizado = Alquiler::factory()->entreFechas('2026-11-01', '2026-12-05')->finalizado()->create();
        $pendiente = Alquiler::factory()->entreFechas('2026-11-01', '2026-12-05')->create();

        $this->artisan('alquileres:mark-atrasado')->expectsOutput('Alquileres vencidos registrados: 0')->assertSuccessful();

        $this->assertNull($finalizado->fresh()->atraso_notificado_en);
        $this->assertNull($pendiente->fresh()->atraso_notificado_en);
    }
}
