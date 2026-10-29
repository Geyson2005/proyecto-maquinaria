<?php

namespace Tests\Feature\Services\Equipment;

use App\Models\Equipment;
use App\Models\EquipmentFile;
use App\Services\Audit\AuditService;
use App\Services\Equipment\EquipmentFileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Tests\Support\FailingAuditService;
use Tests\Support\InteractsWithEquipment;
use Tests\TestCase;


#[CoversClass(EquipmentFileService::class)]
class EquipmentFileServiceTest extends TestCase
{
    use InteractsWithEquipment;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['maquinaria.files.disk' => 'local']);
    }

    public function test_ca067_guarda_la_fotografia_en_la_carpeta_del_equipo_y_registra_el_adjunto(): void
    {
        $admin = $this->admin();
        $equipo = Equipment::factory()->create();

        $adjunto = $this->app->make(EquipmentFileService::class)
            ->store($equipo, UploadedFile::fake()->create('foto.jpg', 200, 'image/jpeg'), $admin);

        $this->assertSame('photo', $adjunto->kind);
        $this->assertSame('foto.jpg', $adjunto->original_name);
        $this->assertSame($admin->id, $adjunto->uploaded_by);
        $this->assertStringStartsWith("equipment/{$equipo->id}/", $adjunto->path);
        Storage::disk('local')->assertExists($adjunto->path);
    }

    public function test_ca067_clasifica_un_pdf_como_documento(): void
    {
        $adjunto = $this->app->make(EquipmentFileService::class)
            ->store(Equipment::factory()->create(), UploadedFile::fake()->create('manual.pdf', 300, 'application/pdf'), $this->admin());

        $this->assertSame('document', $adjunto->kind);
        $this->assertSame('application/pdf', $adjunto->mime);
    }

    public function test_ca067_audita_la_carga_del_adjunto(): void
    {
        $equipo = Equipment::factory()->create();

        $adjunto = $this->app->make(EquipmentFileService::class)
            ->store($equipo, UploadedFile::fake()->create('foto.jpg', 200, 'image/jpeg'), $this->admin());

        $this->assertDatabaseHas('audit_logs', ['action' => 'equipment_file.uploaded', 'entity_id' => $adjunto->id]);
    }

    public function test_ca067_cada_equipo_conserva_sus_propios_adjuntos(): void
    {
        $servicio = $this->app->make(EquipmentFileService::class);
        $admin = $this->admin();
        $uno = Equipment::factory()->create();
        $otro = Equipment::factory()->create();

        $servicio->store($uno, UploadedFile::fake()->create('a.jpg', 100, 'image/jpeg'), $admin);
        $servicio->store($uno, UploadedFile::fake()->create('b.pdf', 100, 'application/pdf'), $admin);
        $servicio->store($otro, UploadedFile::fake()->create('c.jpg', 100, 'image/jpeg'), $admin);

        $this->assertSame(2, EquipmentFile::query()->where('equipment_id', $uno->id)->count());
        $this->assertSame(1, EquipmentFile::query()->where('equipment_id', $otro->id)->count());
    }

    public function test_ca068_si_falla_el_registro_se_borra_el_archivo_del_disco(): void
    {
        $this->app->bind(AuditService::class, FailingAuditService::class);
        $servicio = $this->app->make(EquipmentFileService::class);

        try {
            $servicio->store(Equipment::factory()->create(), UploadedFile::fake()->create('foto.jpg', 200, 'image/jpeg'), $this->admin());

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertDatabaseCount('equipment_files', 0);
            $this->assertSame([], Storage::disk('local')->allFiles());
        }
    }
}