<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Incidents\ReportarIncidenciaSolicitud;
use App\Models\Equipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(ReportarIncidenciaSolicitud::class)]
class ReportarIncidenciaSolicitudTest extends TestCase
{
    use RefreshDatabase;
    use ValidaReglasSolicitudes;

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'equipo_id' => Equipo::factory()->create()->id,
            'tipo' => 'dano',
            'gravedad' => 'alta',
            'descripcion' => 'Fuga de aceite en el brazo hidráulico',
        ], $cambios);
    }

    public function test_ca154_acepta_una_incidencia_completa(): void
    {
        $this->assertEqualsCanonicalizing([], $this->camposInvalidos(ReportarIncidenciaSolicitud::class, $this->datos()));
    }

    public function test_ca155_exige_el_equipo_el_tipo_la_severidad_y_la_descripcion(): void
    {
        $this->assertEqualsCanonicalizing(
            ['descripcion', 'equipo_id', 'gravedad', 'tipo'],
            $this->camposInvalidos(ReportarIncidenciaSolicitud::class, []),
        );
    }

    public function test_ca155_rechaza_tipo_severidad_y_equipo_invalidos(): void
    {
        $this->assertEqualsCanonicalizing(['tipo'], $this->camposInvalidos(ReportarIncidenciaSolicitud::class, $this->datos(['tipo' => 'robo'])));
        $this->assertEqualsCanonicalizing(['gravedad'], $this->camposInvalidos(ReportarIncidenciaSolicitud::class, $this->datos(['gravedad' => 'grave'])));
        $this->assertEqualsCanonicalizing(['equipo_id'], $this->camposInvalidos(ReportarIncidenciaSolicitud::class, $this->datos(['equipo_id' => 999999])));
    }

    public function test_ca155_la_descripcion_tiene_un_minimo_y_un_maximo(): void
    {
        $this->assertEqualsCanonicalizing(['descripcion'], $this->camposInvalidos(ReportarIncidenciaSolicitud::class, $this->datos(['descripcion' => 'ab'])));
        $this->assertEqualsCanonicalizing([], $this->camposInvalidos(ReportarIncidenciaSolicitud::class, $this->datos(['descripcion' => str_repeat('d', 2000)])));
        $this->assertEqualsCanonicalizing(['descripcion'], $this->camposInvalidos(ReportarIncidenciaSolicitud::class, $this->datos(['descripcion' => str_repeat('d', 2001)])));
    }
}
