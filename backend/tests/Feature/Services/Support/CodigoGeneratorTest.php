<?php

namespace Tests\Feature\Services\Support;

use App\Services\Support\GeneradorCodigos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(GeneradorCodigos::class)]
class CodigoGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca091_el_codigo_de_solicitud_tiene_el_formato_re_q_y_seis_digitos(): void
    {
        $this->assertMatchesRegularExpression('/^REQ-\d{6}$/', (new GeneradorCodigos)->codigoSolicitud());
    }

    public function test_ca102_el_codigo_de_reserva_tiene_el_formato_re_s_y_seis_digitos(): void
    {
        $this->assertMatchesRegularExpression('/^RES-\d{6}$/', (new GeneradorCodigos)->codigoReserva());
    }

    public function test_los_codigos_avanzan_y_nunca_se_repiten(): void
    {
        $generador = new GeneradorCodigos;

        $numeros = [];
        foreach (range(1, 5) as $ignorado) {
            $numeros[] = (int) substr($generador->codigoSolicitud(), 4);
        }

        $this->assertSame($numeros, array_values(array_unique($numeros)));
        $this->assertSame($numeros, collect($numeros)->sort()->values()->all());
    }
}
