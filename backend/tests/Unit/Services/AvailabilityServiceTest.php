<?php

namespace Tests\Unit\Services;

use App\Services\Availability\AvailabilityService;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * Clase bajo prueba: App\Services\Availability\AvailabilityService (sin base de datos)
 *
 * Comprueba el cálculo de «hoy» según la zona horaria del negocio y el rango máximo
 * de consulta configurable.
 */
#[CoversClass(AvailabilityService::class)]
class AvailabilityServiceTest extends TestCase
{
    public function test_hoy_se_calcula_en_la_zona_horaria_del_negocio_lima(): void
    {
        config(['maquinaria.timezone' => 'America/Lima']);
        
        $this->travelTo(Carbon::parse('2026-11-13 03:00:00', 'UTC'));

        $this->assertSame('2026-11-12', (new AvailabilityService)->today());
    }

    public function test_hoy_cambia_cuando_se_configura_otra_zona_horaria(): void
    {
        config(['maquinaria.timezone' => 'Asia/Tokyo']);
        $this->travelTo(Carbon::parse('2026-11-13 03:00:00', 'UTC'));

        $this->assertSame('2026-11-13', (new AvailabilityService)->today());
    }

    public function test_ca079_el_rango_maximo_sale_de_la_configuracion(): void
    {
        config(['maquinaria.availability_max_range_days' => 90]);

        $this->assertSame(90, (new AvailabilityService)->maxRangeDays());
    }

    public function test_ca079_el_rango_maximo_nunca_es_menor_que_un_dia(): void
    {
        config(['maquinaria.availability_max_range_days' => 0]);

        $this->assertSame(1, (new AvailabilityService)->maxRangeDays());
    }
}