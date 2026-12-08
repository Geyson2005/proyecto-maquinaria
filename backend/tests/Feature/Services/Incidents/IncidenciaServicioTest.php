<?php

namespace Tests\Feature\Services\Incidents;

use App\Enums\EstadoIncidencia;
use App\Enums\GravedadIncidencia;
use App\Enums\TipoIncidencia;
use App\Models\Equipo;
use App\Models\HistorialEstadoEquipo;
use App\Models\Incidencia;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Incidents\ServicioIncidencia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Tests\Support\InteractuaConAlquileres;
use Tests\Support\ServicioAuditoriaFallida;
use Tests\TestCase;

#[CoversClass(ServicioIncidencia::class)]
class IncidenciaServicioTest extends TestCase
{
    use InteractuaConAlquileres;
    use RefreshDatabase;

    private ServicioIncidencia $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->servicio = $this->app->make(ServicioIncidencia::class);
    }

    private function datos(Equipo $equipo, array $cambios = []): array
    {
        return array_merge([
            'equipo_id' => $equipo->id,
            'tipo' => 'dano',
            'gravedad' => 'alta',
            'descripcion' => 'Fuga de aceite en el brazo hidráulico',
        ], $cambios);
    }

    public function test_ca154_registra_una_incidencia_manual_abierta_con_su_codigo_y_su_autor(): void
    {
        $equipo = Equipo::factory()->create();
        $tecnico = $this->tecnico();

        $incidencia = $this->servicio->reportar($this->datos($equipo, ['descripcion' => '  Fuga de aceite  ']), $tecnico);

        $this->assertMatchesRegularExpression('/^INC-\d{6}$/', $incidencia->codigo);
        $this->assertSame(EstadoIncidencia::Abierta, $incidencia->fresh()->estado);
        $this->assertSame('manual', $incidencia->origen);
        $this->assertSame([TipoIncidencia::Dano, GravedadIncidencia::Alta], [$incidencia->tipo, $incidencia->gravedad]);
        $this->assertSame('Fuga de aceite', $incidencia->descripcion);
        $this->assertSame($tecnico->id, $incidencia->reportado_por);
        $this->assertNull($incidencia->alquiler_id);
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'incidencia.creada', 'entidad_id' => $incidencia->id, 'usuario_id' => $tecnico->id]);
    }

    public function test_ca155_una_descripcion_vacia_se_rechaza_y_no_se_registra(): void
    {
        $this->assertValidacion(fn () => $this->servicio->reportar($this->datos(Equipo::factory()->create(), ['descripcion' => '   ']), $this->tecnico()), 'descripcion');

        $this->assertDatabaseCount('incidencias', 0);
    }

    public function test_ca159_revisar_pasa_la_incidencia_a_en_revision_con_quien_y_cuando(): void
    {
        $equipo = Equipo::factory()->create();
        $incidencia = $this->servicio->reportar($this->datos($equipo), $this->encargado());
        $tecnico = $this->tecnico();

        $revisada = $this->servicio->revisar($incidencia, $tecnico);

        $this->assertSame(EstadoIncidencia::EnRevision, $revisada->fresh()->estado);
        $this->assertSame($tecnico->id, $revisada->revisado_por);
        $this->assertNotNull($revisada->fresh()->revisado_en);
        $this->assertSame('disponible', $equipo->fresh()->estado->value);
    }

    public function test_ca159_revisar_la_incidencia_de_un_equipo_danado_lo_manda_a_mantenimiento_y_queda_en_el_historial(): void
    {
        $equipo = Equipo::factory()->danado()->create();
        $incidencia = $this->servicio->reportar($this->datos($equipo), $this->encargado());

        $this->servicio->revisar($incidencia, $this->tecnico());

        $this->assertSame('mantenimiento', $equipo->fresh()->estado->value);

        $historial = HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->sole();

        $this->assertSame(['incidencia', $incidencia->id], [$historial->tipo_contexto, $historial->contexto_id]);
        $this->assertSame("Incidencia {$incidencia->codigo} en revisión", $historial->motivo);
    }

    public function test_ca159_una_incidencia_en_revision_o_resuelta_no_se_puede_revisar_otra_vez(): void
    {
        $enRevision = Incidencia::factory()->enRevision()->create();
        $resuelta = Incidencia::factory()->resuelta()->create();

        $this->assertViolacion(fn () => $this->servicio->revisar($enRevision, $this->tecnico()), 'TRANSICION_INCIDENCIA_INVALIDA', 422);
        $this->assertViolacion(fn () => $this->servicio->revisar($resuelta, $this->tecnico()), 'TRANSICION_INCIDENCIA_INVALIDA', 422);
    }

    public function test_ca159_resuelve_una_incidencia_abierta_o_en_revision_con_notas_usuario_y_fecha(): void
    {
        $tecnico = $this->tecnico();

        foreach ([Incidencia::factory()->create(), Incidencia::factory()->enRevision()->create()] as $incidencia) {
            $resuelta = $this->servicio->resolver($incidencia, '  Se cambió el sello  ', $tecnico);

            $this->assertSame(EstadoIncidencia::Resuelta, $resuelta->fresh()->estado);
            $this->assertSame('Se cambió el sello', $resuelta->fresh()->notas_resolucion);
            $this->assertSame($tecnico->id, $resuelta->resuelto_por);
            $this->assertNotNull($resuelta->fresh()->resuelto_en);
            $this->assertDatabaseHas('registros_auditoria', ['accion' => 'incidencia.resuelta', 'entidad_id' => $incidencia->id]);
        }
    }

    public function test_ca160_resolver_la_incidencia_no_habilita_automaticamente_al_equipo_danado(): void
    {
        $equipo = Equipo::factory()->danado()->create();
        $incidencia = $this->servicio->reportar($this->datos($equipo), $this->encargado());

        $this->servicio->resolver($incidencia, 'Reparado', $this->tecnico());

        $this->assertSame('danado', $equipo->fresh()->estado->value);
    }

    public function test_ca159_las_notas_son_obligatorias_y_una_incidencia_resuelta_no_se_resuelve_otra_vez(): void
    {
        $abierta = Incidencia::factory()->create();

        $this->assertValidacion(fn () => $this->servicio->resolver($abierta, '   ', $this->tecnico()), 'notas_resolucion');
        $this->assertSame(EstadoIncidencia::Abierta, $abierta->fresh()->estado);

        $this->assertViolacion(fn () => $this->servicio->resolver(Incidencia::factory()->resuelta()->create(), 'Otra vez', $this->tecnico()), 'TRANSICION_INCIDENCIA_INVALIDA', 422);
    }

    public function test_ca159_la_resolucion_es_atomica_si_falla_la_auditoria(): void
    {
        $incidencia = Incidencia::factory()->create();

        $this->app->bind(ServicioAuditoria::class, ServicioAuditoriaFallida::class);
        $servicio = $this->app->make(ServicioIncidencia::class);

        try {
            $servicio->resolver($incidencia, 'Reparado', Usuario::factory()->tecnico()->create());

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertSame(EstadoIncidencia::Abierta, $incidencia->fresh()->estado);
            $this->assertNull($incidencia->fresh()->resuelto_en);
        }
    }
}
