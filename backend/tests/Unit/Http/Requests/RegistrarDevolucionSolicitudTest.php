<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Rentals\RegistrarDevolucionSolicitud;
use App\Models\Equipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConAlquileres;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(RegistrarDevolucionSolicitud::class)]
class RegistrarDevolucionSolicitudTest extends TestCase
{
    use InteractuaConAlquileres;
    use RefreshDatabase;
    use ValidaReglasSolicitudes;

    public function test_ca145_acepta_una_devolucion_con_cada_resultado(): void
    {
        foreach (['bueno', 'requiere_mantenimiento', 'danado'] as $resultado) {
            $datos = $this->datosDevolucion([Equipo::factory()->create()], $resultado);

            $this->assertEqualsCanonicalizing([], $this->camposInvalidos(RegistrarDevolucionSolicitud::class, $datos), $resultado);
        }
    }

    public function test_ca145_exige_la_fecha_y_al_menos_un_equipo(): void
    {
        $this->assertEqualsCanonicalizing(['fecha_devolucion', 'detalles'], $this->camposInvalidos(RegistrarDevolucionSolicitud::class, []));
    }

    public function test_ca146_rechaza_un_resultado_o_una_condicion_desconocida(): void
    {
        $datos = $this->datosDevolucion([Equipo::factory()->create()]);
        $datos['detalles'][0]['resultado'] = 'perdido';
        $datos['detalles'][0]['condicion'] = 'excelente';

        $this->assertEqualsCanonicalizing(['detalles.0.condicion', 'detalles.0.resultado'], $this->camposInvalidos(RegistrarDevolucionSolicitud::class, $datos));
    }

    public function test_ca147_rechaza_equipos_repetidos(): void
    {
        $equipo = Equipo::factory()->create();

        $this->assertEqualsCanonicalizing(
            ['detalles.0.equipo_id', 'detalles.1.equipo_id'],
            $this->camposInvalidos(RegistrarDevolucionSolicitud::class, $this->datosDevolucion([$equipo, $equipo])),
        );
    }

    public function test_ca148_rechaza_un_formato_de_fecha_invalido(): void
    {
        $this->assertEqualsCanonicalizing(
            ['fecha_devolucion'],
            $this->camposInvalidos(RegistrarDevolucionSolicitud::class, $this->datosDevolucion([Equipo::factory()->create()], 'bueno', ['fecha_devolucion' => '14/12/2026'])),
        );
    }
}
