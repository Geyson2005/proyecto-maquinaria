<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\Api\V1\ArchivoEquipoController;
use App\Models\ArchivoEquipo;
use App\Models\Equipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\InteractuaConEquipos;
use Tests\TestCase;

#[CoversClass(ArchivoEquipoController::class)]
class EquipoArchivoControllerTest extends TestCase
{
    use InteractuaConEquipos;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['maquinaria.archivos.disk' => 'local']);
    }

    private function subir(Equipo $equipo, UploadedFile $archivo, $usuario)
    {
        return $this->actingAs($usuario)
            ->post("/api/v1/equipos/{$equipo->id}/archivos", ['file' => $archivo], ['Accept' => 'application/json']);
    }

    public function test_ca067_una_fotografia_valida_queda_asociada_al_equipo(): void
    {
        $administracion = $this->administrador();
        $equipo = Equipo::factory()->create();

        $this->subir($equipo, UploadedFile::fake()->create('foto.jpg', 200, 'image/jpeg'), $administracion)
            ->assertCreated()
            ->assertJsonPath('data.clase', 'foto')
            ->assertJsonPath('data.nombre_original', 'foto.jpg')
            ->assertJsonPath('data.subido_por', $administracion->id);

        $archivo = ArchivoEquipo::query()->where('equipo_id', $equipo->id)->sole();

        Storage::disk('local')->assertExists($archivo->ruta);
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'archivo_equipo.subido', 'entidad_id' => $archivo->id]);
    }

    public function test_ca067_un_documento_pdf_valido_se_guarda_como_documento(): void
    {
        $this->subir(Equipo::factory()->create(), UploadedFile::fake()->create('manual.pdf', 300, 'application/pdf'), $this->administrador())
            ->assertCreated()
            ->assertJsonPath('data.clase', 'documento');
    }

    public function test_ca067_los_adjuntos_son_visibles_y_descargables_para_los_roles_internos(): void
    {
        $equipo = Equipo::factory()->create();
        $this->subir($equipo, UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg'), $this->administrador())->assertCreated();
        $this->subir($equipo, UploadedFile::fake()->create('manual.pdf', 100, 'application/pdf'), $this->administrador())->assertCreated();

        $encargado = $this->encargado();

        $respuesta = $this->actingAs($encargado)
            ->getJson("/api/v1/equipos/{$equipo->id}/archivos")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($this->tecnico())->getJson("/api/v1/equipos/{$equipo->id}/archivos")->assertOk();
        $this->actingAs($encargado)->get($respuesta->json('data.0.url_descarga'))->assertOk();

        $otro = Equipo::factory()->create();
        $idAjeno = $respuesta->json('data.0.id');

        $this->actingAs($encargado)->get("/api/v1/equipos/{$otro->id}/archivos/{$idAjeno}")->assertNotFound();
    }

    public function test_ca067_solo_el_administrador_adjunta_archivos(): void
    {
        $equipo = Equipo::factory()->create();
        $archivo = UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg');

        $this->subir($equipo, $archivo, $this->encargado())->assertForbidden();
        $this->subir($equipo, $archivo, $this->tecnico())->assertForbidden();

        $this->assertDatabaseCount('archivos_equipos', 0);
    }

    public function test_ca068_un_archivo_que_supera_el_tamano_maximo_se_rechaza_y_no_se_almacena(): void
    {
        $this->subir(Equipo::factory()->create(), UploadedFile::fake()->create('grande.pdf', 6000, 'application/pdf'), $this->administrador())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['file']);

        $this->assertDatabaseCount('archivos_equipos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_ca068_un_formato_no_permitido_se_rechaza_con_un_mensaje_claro(): void
    {
        $equipo = Equipo::factory()->create();

        $this->subir($equipo, UploadedFile::fake()->create('virus.exe', 100, 'application/x-msdownload'), $this->administrador())
            ->assertStatus(422)
            ->assertJsonPath('errors.file.0', 'Formato no permitido. Use JPG, PNG, WEBP o PDF.');

        $this->subir($equipo, UploadedFile::fake()->create('notas.txt', 10, 'text/plain'), $this->administrador())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['file']);

        $this->assertDatabaseCount('archivos_equipos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_ca068_sin_archivo_se_rechaza(): void
    {
        $equipo = Equipo::factory()->create();

        $this->actingAs($this->administrador())
            ->postJson("/api/v1/equipos/{$equipo->id}/archivos", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['file']);
    }

    public function test_ca068_un_archivo_justo_en_el_limite_de_tamano_si_se_acepta(): void
    {
        $this->subir(Equipo::factory()->create(), UploadedFile::fake()->create('limite.pdf', 5120, 'application/pdf'), $this->administrador())
            ->assertCreated();
    }
}
