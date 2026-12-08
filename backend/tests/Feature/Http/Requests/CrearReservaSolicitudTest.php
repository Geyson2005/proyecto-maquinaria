<?php

namespace Tests\Feature\Http\Requests;

use App\Http\Requests\Reservations\CrearReservaSolicitud;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\SolicitudAlquiler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(CrearReservaSolicitud::class)]
class CrearReservaSolicitudTest extends TestCase
{
    use RefreshDatabase;
    use ValidaReglasSolicitudes;

    private function directa(array $cambios = []): array
    {
        return array_merge([
            'cliente_id' => Cliente::factory()->create()->id,
            'fecha_inicio' => '2026-12-10',
            'fecha_fin' => '2026-12-15',
            'ids_equipos' => [Equipo::factory()->create()->id],
        ], $cambios);
    }

    public function test_ca105_acepta_una_reserva_directa_completa(): void
    {
        $this->assertEqualsCanonicalizing([], $this->camposInvalidos(CrearReservaSolicitud::class, $this->directa()));
    }

    public function test_ca102_acepta_una_reserva_desde_una_solicitud_sin_mas_datos(): void
    {
        $solicitud = SolicitudAlquiler::factory()->aprobada()->create();

        $this->assertEqualsCanonicalizing([], $this->camposInvalidos(CrearReservaSolicitud::class, ['solicitud_alquiler_id' => $solicitud->id]));
    }

    public function test_ca105_sin_solicitud_exige_cliente_periodo_y_equipos(): void
    {
        $this->assertEqualsCanonicalizing(
            ['cliente_id', 'fecha_fin', 'ids_equipos', 'fecha_inicio'],
            $this->camposInvalidos(CrearReservaSolicitud::class, []),
        );
    }

    public function test_ca102_rechaza_una_solicitud_inexistente(): void
    {
        $this->assertEqualsCanonicalizing(['solicitud_alquiler_id'], $this->camposInvalidos(CrearReservaSolicitud::class, ['solicitud_alquiler_id' => 999999]));
    }

    public function test_ca105_rechaza_equipos_inexistentes_y_repetidos(): void
    {
        $this->assertEqualsCanonicalizing(['ids_equipos.0'], $this->camposInvalidos(CrearReservaSolicitud::class, $this->directa(['ids_equipos' => [999999]])));

        $equipo = Equipo::factory()->create();

        $this->assertEqualsCanonicalizing(
            ['ids_equipos.0', 'ids_equipos.1'],
            $this->camposInvalidos(CrearReservaSolicitud::class, $this->directa(['ids_equipos' => [$equipo->id, $equipo->id]])),
        );
    }

    public function test_ca105_rechaza_una_fecha_final_anterior_a_la_inicial(): void
    {
        $this->assertEqualsCanonicalizing(['fecha_fin'], $this->camposInvalidos(CrearReservaSolicitud::class, $this->directa(['fecha_fin' => '2026-12-01'])));
    }

    public function test_ca105_rechaza_un_cliente_inexistente(): void
    {
        $this->assertEqualsCanonicalizing(['cliente_id'], $this->camposInvalidos(CrearReservaSolicitud::class, $this->directa(['cliente_id' => 999999])));
    }

    public function test_ca115_el_vencimiento_debe_ser_futuro(): void
    {
        $this->assertEqualsCanonicalizing(['vence_en'], $this->camposInvalidos(CrearReservaSolicitud::class, $this->directa(['vence_en' => '2020-01-01 10:00:00'])));
        $this->assertEqualsCanonicalizing([], $this->camposInvalidos(CrearReservaSolicitud::class, $this->directa(['vence_en' => now()->addDays(3)->toDateTimeString()])));
    }

    public function test_ca105_rechaza_mas_de_veinte_equipos(): void
    {
        $ids = Equipo::factory()->count(21)->create()->pluck('id')->all();

        $this->assertEqualsCanonicalizing(['ids_equipos'], $this->camposInvalidos(CrearReservaSolicitud::class, $this->directa(['ids_equipos' => $ids])));
    }
}
