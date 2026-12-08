<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Rentals\RegistrarEntregaSolicitud;
use App\Models\Equipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConAlquileres;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(RegistrarEntregaSolicitud::class)]
class RegistrarEntregaSolicitudTest extends TestCase
{
    use InteractuaConAlquileres;
    use RefreshDatabase;
    use ValidaReglasSolicitudes;

    public function test_ca131_acepta_una_entrega_completa(): void
    {
        $datos = $this->datosEntrega([Equipo::factory()->create(), Equipo::factory()->create()]);

        $this->assertEqualsCanonicalizing([], $this->camposInvalidos(RegistrarEntregaSolicitud::class, $datos));
    }

    public function test_ca131_exige_la_fecha_y_al_menos_un_equipo(): void
    {
        $this->assertEqualsCanonicalizing(['fecha_entrega', 'detalles'], $this->camposInvalidos(RegistrarEntregaSolicitud::class, []));
        $this->assertEqualsCanonicalizing(['detalles'], $this->camposInvalidos(RegistrarEntregaSolicitud::class, ['fecha_entrega' => '2026-12-12', 'detalles' => []]));
    }

    public function test_ca131_rechaza_una_condicion_desconocida_y_una_fecha_invalida(): void
    {
        $datos = $this->datosEntrega([Equipo::factory()->create()]);
        $datos['detalles'][0]['condicion'] = 'excelente';

        $this->assertEqualsCanonicalizing(['detalles.0.condicion'], $this->camposInvalidos(RegistrarEntregaSolicitud::class, $datos));
        $this->assertEqualsCanonicalizing(['fecha_entrega'], $this->camposInvalidos(RegistrarEntregaSolicitud::class, $this->datosEntrega([Equipo::factory()->create()], ['fecha_entrega' => '12/12/2026'])));
    }

    public function test_ca134_rechaza_equipos_repetidos_o_inexistentes(): void
    {
        $equipo = Equipo::factory()->create();

        $this->assertEqualsCanonicalizing(
            ['detalles.0.equipo_id', 'detalles.1.equipo_id'],
            $this->camposInvalidos(RegistrarEntregaSolicitud::class, $this->datosEntrega([$equipo, $equipo])),
        );

        $datos = $this->datosEntrega([$equipo]);
        $datos['detalles'][0]['equipo_id'] = 999999;

        $this->assertEqualsCanonicalizing(['detalles.0.equipo_id'], $this->camposInvalidos(RegistrarEntregaSolicitud::class, $datos));
    }

    public function test_ca131_limita_el_largo_de_los_textos(): void
    {
        $datos = $this->datosEntrega([Equipo::factory()->create()], ['nombre_receptor' => str_repeat('n', 151)]);
        $datos['detalles'][0]['accesorios'] = str_repeat('a', 1001);

        $this->assertEqualsCanonicalizing(['detalles.0.accesorios', 'nombre_receptor'], $this->camposInvalidos(RegistrarEntregaSolicitud::class, $datos));
    }
}
