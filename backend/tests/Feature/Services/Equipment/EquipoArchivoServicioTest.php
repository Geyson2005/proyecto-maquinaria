<?php

namespace Tests\Feature\Services\Equipment;

use App\Models\ArchivoEquipo;
use App\Models\Equipo;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Equipment\ServicioArchivoEquipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Tests\Support\InteractuaConEquipos;
use Tests\Support\ServicioAuditoriaFallida;
use Tests\TestCase;

#[CoversClass(ServicioArchivoEquipo::class)]
class EquipoArchivoServicioTest extends TestCase
{
    use InteractuaConEquipos;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['maquinaria.archivos.disk' => 'local']);
    }

    public function test_ca067_guarda_la_fotografia_en_la_carpeta_del_equipo_y_registra_el_adjunto(): void
    {
        $administracion = $this->administrador();
        $equipo = Equipo::factory()->create();

        $adjunto = $this->app->make(ServicioArchivoEquipo::class)
            ->store($equipo, UploadedFile::fake()->create('foto.jpg', 200, 'image/jpeg'), $administracion);

        $this->assertSame('foto', $adjunto->clase);
        $this->assertSame('foto.jpg', $adjunto->nombre_original);
        $this->assertSame($administracion->id, $adjunto->subido_por);
        $this->assertStringStartsWith("equipos/{$equipo->id}/", $adjunto->ruta);
        Storage::disk('local')->assertExists($adjunto->ruta);
    }

    public function test_ca067_clasifica_un_pdf_como_documento(): void
    {
        $adjunto = $this->app->make(ServicioArchivoEquipo::class)
            ->store(Equipo::factory()->create(), UploadedFile::fake()->create('manual.pdf', 300, 'application/pdf'), $this->administrador());

        $this->assertSame('documento', $adjunto->clase);
        $this->assertSame('application/pdf', $adjunto->mime);
    }

    public function test_ca067_audita_la_carga_del_adjunto(): void
    {
        $equipo = Equipo::factory()->create();

        $adjunto = $this->app->make(ServicioArchivoEquipo::class)
            ->store($equipo, UploadedFile::fake()->create('foto.jpg', 200, 'image/jpeg'), $this->administrador());

        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'archivo_equipo.subido', 'entidad_id' => $adjunto->id]);
    }

    public function test_ca067_cada_equipo_conserva_sus_propios_adjuntos(): void
    {
        $servicio = $this->app->make(ServicioArchivoEquipo::class);
        $administracion = $this->administrador();
        $uno = Equipo::factory()->create();
        $otro = Equipo::factory()->create();

        $servicio->store($uno, UploadedFile::fake()->create('a.jpg', 100, 'image/jpeg'), $administracion);
        $servicio->store($uno, UploadedFile::fake()->create('b.pdf', 100, 'application/pdf'), $administracion);
        $servicio->store($otro, UploadedFile::fake()->create('c.jpg', 100, 'image/jpeg'), $administracion);

        $this->assertSame(2, ArchivoEquipo::query()->where('equipo_id', $uno->id)->count());
        $this->assertSame(1, ArchivoEquipo::query()->where('equipo_id', $otro->id)->count());
    }

    public function test_ca068_si_falla_el_registro_se_borra_el_archivo_del_disco(): void
    {
        $this->app->bind(ServicioAuditoria::class, ServicioAuditoriaFallida::class);
        $servicio = $this->app->make(ServicioArchivoEquipo::class);

        try {
            $servicio->store(Equipo::factory()->create(), UploadedFile::fake()->create('foto.jpg', 200, 'image/jpeg'), $this->administrador());

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertDatabaseCount('archivos_equipos', 0);
            $this->assertSame([], Storage::disk('local')->allFiles());
        }
    }
}
