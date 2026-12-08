<?php

namespace Tests\Unit\Services;

use App\Services\Availability\ServicioDisponibilidad;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ServicioDisponibilidad::class)]
class DisponibilidadServicioTest extends TestCase
{
    public function test_hoy_se_calcula_en_la_zona_horaria_del_negocio_lima(): void
    {
        config(['maquinaria.zona_horaria' => 'America/Lima']);

        $this->travelTo(Carbon::parse('2026-11-13 03:00:00', 'UTC'));

        $this->assertSame('2026-11-12', (new ServicioDisponibilidad)->hoy());
    }

    public function test_hoy_cambia_cuando_se_configura_otra_zona_horaria(): void
    {
        config(['maquinaria.zona_horaria' => 'Asia/Tokyo']);
        $this->travelTo(Carbon::parse('2026-11-13 03:00:00', 'UTC'));

        $this->assertSame('2026-11-13', (new ServicioDisponibilidad)->hoy());
    }

    public function test_ca079_el_rango_maximo_sale_de_la_configuracion(): void
    {
        config(['maquinaria.maximo_dias_rango_disponibilidad' => 90]);

        $this->assertSame(90, (new ServicioDisponibilidad)->maximoDiasRango());
    }

    public function test_ca079_el_rango_maximo_nunca_es_menor_que_un_dia(): void
    {
        config(['maquinaria.maximo_dias_rango_disponibilidad' => 0]);

        $this->assertSame(1, (new ServicioDisponibilidad)->maximoDiasRango());
    }
}
