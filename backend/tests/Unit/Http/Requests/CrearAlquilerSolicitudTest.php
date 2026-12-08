<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Rentals\CrearSolicitudAlquiler;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\Reserva;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(CrearSolicitudAlquiler::class)]
class CrearAlquilerSolicitudTest extends TestCase
{
    use RefreshDatabase;
    use ValidaReglasSolicitudes;

    private function directo(array $cambios = []): array
    {
        return array_merge([
            'cliente_id' => Cliente::factory()->create()->id,
            'fecha_inicio' => '2026-12-10',
            'fecha_devolucion_prevista' => '2026-12-15',
            'ids_equipos' => [Equipo::factory()->create()->id],
        ], $cambios);
    }

    public function test_ca122_acepta_un_alquiler_directo_completo_con_o_sin_monto(): void
    {
        $this->assertEqualsCanonicalizing([], $this->camposInvalidos(CrearSolicitudAlquiler::class, $this->directo()));
        $this->assertEqualsCanonicalizing([], $this->camposInvalidos(CrearSolicitudAlquiler::class, $this->directo(['monto_total' => 1500.5])));
    }

    public function test_ca121_acepta_un_alquiler_desde_una_reserva_sin_mas_datos(): void
    {
        $reserva = Reserva::factory()->create();

        $this->assertEqualsCanonicalizing([], $this->camposInvalidos(CrearSolicitudAlquiler::class, ['reserva_id' => $reserva->id]));
    }

    public function test_ca123_sin_reserva_exige_cliente_periodo_y_equipos(): void
    {
        $this->assertEqualsCanonicalizing(
            ['cliente_id', 'ids_equipos', 'fecha_devolucion_prevista', 'fecha_inicio'],
            $this->camposInvalidos(CrearSolicitudAlquiler::class, []),
        );
    }

    public function test_ca123_rechaza_una_fecha_prevista_anterior_al_inicio(): void
    {
        $errores = $this->erroresDe(CrearSolicitudAlquiler::class, $this->directo(['fecha_devolucion_prevista' => '2026-12-01']));

        $this->assertSame(['La fecha prevista de devolución no puede ser anterior al inicio.'], $errores['fecha_devolucion_prevista']);
    }

    public function test_ca123_rechaza_cliente_reserva_y_equipos_inexistentes_o_repetidos(): void
    {
        $this->assertEqualsCanonicalizing(['cliente_id'], $this->camposInvalidos(CrearSolicitudAlquiler::class, $this->directo(['cliente_id' => 999999])));
        $this->assertEqualsCanonicalizing(['reserva_id'], $this->camposInvalidos(CrearSolicitudAlquiler::class, ['reserva_id' => 999999]));
        $this->assertEqualsCanonicalizing(['ids_equipos.0'], $this->camposInvalidos(CrearSolicitudAlquiler::class, $this->directo(['ids_equipos' => [999999]])));

        $equipo = Equipo::factory()->create();

        $this->assertEqualsCanonicalizing(
            ['ids_equipos.0', 'ids_equipos.1'],
            $this->camposInvalidos(CrearSolicitudAlquiler::class, $this->directo(['ids_equipos' => [$equipo->id, $equipo->id]])),
        );
    }

    public function test_ca124_el_monto_no_puede_ser_negativo_pero_cero_si_se_acepta(): void
    {
        $this->assertEqualsCanonicalizing(['monto_total'], $this->camposInvalidos(CrearSolicitudAlquiler::class, $this->directo(['monto_total' => -1])));
        $this->assertEqualsCanonicalizing([], $this->camposInvalidos(CrearSolicitudAlquiler::class, $this->directo(['monto_total' => 0])));
        $this->assertEqualsCanonicalizing(['monto_total'], $this->camposInvalidos(CrearSolicitudAlquiler::class, $this->directo(['monto_total' => 'abc'])));
    }
}
