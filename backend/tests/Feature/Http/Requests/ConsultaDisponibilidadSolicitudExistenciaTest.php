<?php

namespace Tests\Feature\Http\Requests;

use App\Http\Requests\Availability\ConsultaDisponibilidadSolicitud;
use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(ConsultaDisponibilidadSolicitud::class)]
class ConsultaDisponibilidadSolicitudExistenciaTest extends TestCase
{
    use RefreshDatabase;
    use ValidaReglasSolicitudes;

    private const RANGO = ['inicio' => '2026-11-10', 'fin' => '2026-11-15'];

    public function test_ca080_acepta_una_categoria_existente(): void
    {
        $categoria = CategoriaEquipo::factory()->create();

        $this->assertEqualsCanonicalizing([], $this->camposInvalidos(ConsultaDisponibilidadSolicitud::class, array_merge(self::RANGO, ['categoria_id' => $categoria->id])));
    }

    public function test_ca080_rechaza_una_categoria_inexistente(): void
    {
        $this->assertEqualsCanonicalizing(['categoria_id'], $this->camposInvalidos(ConsultaDisponibilidadSolicitud::class, array_merge(self::RANGO, ['categoria_id' => 999999])));
    }

    public function test_ca080_acepta_un_equipo_existente(): void
    {
        $equipo = Equipo::factory()->create();

        $this->assertEqualsCanonicalizing([], $this->camposInvalidos(ConsultaDisponibilidadSolicitud::class, array_merge(self::RANGO, ['equipo_id' => $equipo->id])));
    }

    public function test_ca080_rechaza_un_equipo_inexistente(): void
    {
        $this->assertEqualsCanonicalizing(['equipo_id'], $this->camposInvalidos(ConsultaDisponibilidadSolicitud::class, array_merge(self::RANGO, ['equipo_id' => 999999])));
    }
}
