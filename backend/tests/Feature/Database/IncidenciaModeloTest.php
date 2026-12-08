<?php

namespace Tests\Feature\Database;

use App\Enums\EstadoIncidencia;
use App\Enums\GravedadIncidencia;
use App\Enums\TipoIncidencia;
use App\Models\Alquiler;
use App\Models\ArchivoEvidencia;
use App\Models\Equipo;
use App\Models\Incidencia;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(Incidencia::class)]
class IncidenciaModeloTest extends TestCase
{
    use RefreshDatabase;

    public function test_ca154_pertenece_al_equipo_al_alquiler_y_a_quien_la_reporto(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = Alquiler::factory()->create();
        $reportante = Usuario::factory()->tecnico()->create();

        $incidencia = Incidencia::factory()->create([
            'equipo_id' => $equipo->id, 'alquiler_id' => $alquiler->id, 'reportado_por' => $reportante->id,
        ]);

        $this->assertTrue($incidencia->equipos->is($equipo));
        $this->assertTrue($incidencia->alquiler->is($alquiler));
        $this->assertTrue($incidencia->reportador->is($reportante));
    }

    public function test_ca159_guarda_quien_la_reviso_y_quien_la_resolvio(): void
    {
        $revisor = Usuario::factory()->tecnico()->create();
        $resolutor = Usuario::factory()->tecnico()->create();

        $enRevision = Incidencia::factory()->enRevision()->create(['revisado_por' => $revisor->id]);
        $resuelta = Incidencia::factory()->resuelta()->create(['resuelto_por' => $resolutor->id]);

        $this->assertTrue($enRevision->revisor->is($revisor));
        $this->assertNotNull($enRevision->revisado_en);
        $this->assertTrue($resuelta->responsableResolucion->is($resolutor));
        $this->assertSame('Reparación completada', $resuelta->fresh()->notas_resolucion);
    }

    public function test_ca154_el_tipo_la_severidad_y_el_estado_se_guardan_y_se_leen_como_enum(): void
    {
        $incidencia = Incidencia::factory()->create(['tipo' => 'pieza_faltante', 'gravedad' => 'critica'])->fresh();

        $this->assertSame(TipoIncidencia::PiezaFaltante, $incidencia->tipo);
        $this->assertSame(GravedadIncidencia::Critica, $incidencia->gravedad);
        $this->assertSame(EstadoIncidencia::Abierta, $incidencia->estado);
    }

    public function test_ca156_el_scope_de_bloqueantes_incluye_abiertas_y_en_revision_pero_no_resueltas(): void
    {
        Incidencia::factory()->create();
        Incidencia::factory()->enRevision()->create();
        Incidencia::factory()->resuelta()->create();

        $this->assertSame(2, Incidencia::query()->bloqueante()->count());
        $this->assertSame(3, Incidencia::query()->count());
    }

    public function test_ca156_se_pueden_consultar_las_incidencias_bloqueantes_de_un_equipo(): void
    {
        $equipo = Equipo::factory()->create();

        Incidencia::factory()->create(['equipo_id' => $equipo->id]);
        Incidencia::factory()->resuelta()->create(['equipo_id' => $equipo->id]);
        Incidencia::factory()->create();

        $this->assertSame(1, Incidencia::query()->bloqueante()->where('equipo_id', $equipo->id)->count());
    }

    public function test_ca162_las_fotografias_de_la_incidencia_no_se_mezclan_con_las_de_una_entrega(): void
    {
        $incidencia = Incidencia::factory()->create();

        ArchivoEvidencia::factory()->paraIncidencia($incidencia)->create();
        ArchivoEvidencia::factory()->create(['tipo_entidad' => 'entrega', 'entidad_id' => $incidencia->id]);

        $this->assertCount(1, $incidencia->evidencias);
        $this->assertSame('incidencia', $incidencia->evidencias->first()->tipo_entidad);
    }
}
