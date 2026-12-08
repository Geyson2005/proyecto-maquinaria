<?php

namespace Tests\Feature\Services\Equipment;

use App\Enums\EstadoEquipo;
use App\Models\Equipo;
use App\Models\Incidencia;
use App\Services\Equipment\ServicioEquipoEstado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractuaConAlquileres;
use Tests\TestCase;

#[CoversClass(ServicioEquipoEstado::class)]
class EquipoEstadoServicioIncidenciasTest extends TestCase
{
    use InteractuaConAlquileres;
    use RefreshDatabase;

    private ServicioEquipoEstado $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-11-12');
        $this->servicio = $this->app->make(ServicioEquipoEstado::class);
    }

    public function test_ca158_un_equipo_con_una_incidencia_abierta_no_pasa_a_disponible_y_se_listan_las_incidencias(): void
    {
        $equipo = Equipo::factory()->enMantenimiento()->create();
        $incidencia = Incidencia::factory()->create(['equipo_id' => $equipo->id]);

        $datos = $this->assertViolacion(fn () => $this->servicio->cambiarEstado($equipo, EstadoEquipo::Disponible, null, $this->administrador()), 'EQUIPO_TIENE_INCIDENCIAS_ABIERTAS', 409);

        $this->assertSame([['id' => $incidencia->id, 'codigo' => $incidencia->codigo, 'estado' => 'Abierta']], $datos['incidencias']);
        $this->assertSame('mantenimiento', $equipo->fresh()->estado->value);
        $this->assertDatabaseCount('historiales_estados_equipos', 0);
    }

    public function test_ca158_una_incidencia_en_revision_tambien_lo_impide(): void
    {
        $equipo = Equipo::factory()->enMantenimiento()->create();
        Incidencia::factory()->enRevision()->create(['equipo_id' => $equipo->id]);

        $this->assertViolacion(fn () => $this->servicio->cambiarEstado($equipo, EstadoEquipo::Disponible, null, $this->administrador()), 'EQUIPO_TIENE_INCIDENCIAS_ABIERTAS', 409);
    }

    public function test_ca158_reactivar_un_equipo_inactivo_con_incidencias_abiertas_tambien_se_rechaza(): void
    {
        $equipo = Equipo::factory()->inactivo()->create();
        Incidencia::factory()->create(['equipo_id' => $equipo->id]);

        $this->assertViolacion(fn () => $this->servicio->cambiarEstado($equipo, EstadoEquipo::Disponible, null, $this->administrador()), 'EQUIPO_TIENE_INCIDENCIAS_ABIERTAS', 409);
    }

    public function test_ca158_con_la_incidencia_resuelta_el_equipo_vuelve_a_disponible(): void
    {
        $equipo = Equipo::factory()->enMantenimiento()->create();
        Incidencia::factory()->resuelta()->create(['equipo_id' => $equipo->id]);
        Incidencia::factory()->create();

        $this->servicio->cambiarEstado($equipo, EstadoEquipo::Disponible, null, $this->administrador());

        $this->assertSame('disponible', $equipo->fresh()->estado->value);
    }

    public static function otrasTransiciones(): array
    {
        return [
            'mantenimiento a inactivo' => ['mantenimiento', 'inactivo'],
            'dañado a inactivo' => ['danado', 'inactivo'],
            'disponible a mantenimiento' => ['disponible', 'mantenimiento'],
        ];
    }

    #[DataProvider('otrasTransiciones')]
    public function test_ca158_las_demas_transiciones_no_se_ven_afectadas_por_las_incidencias_abiertas(string $inicial, string $destino): void
    {
        $equipo = Equipo::factory()->create(['estado' => $inicial]);
        Incidencia::factory()->create(['equipo_id' => $equipo->id]);

        $this->servicio->cambiarEstado($equipo, EstadoEquipo::from($destino), 'Motivo de prueba', $this->administrador());

        $this->assertSame($destino, $equipo->fresh()->estado->value);
    }
}
