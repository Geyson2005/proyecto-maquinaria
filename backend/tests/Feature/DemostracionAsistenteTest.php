<?php

namespace Tests\Feature;

use App\Enums\RolUsuario;
use App\Models\SolicitudAlquiler;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemostracionAsistenteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemostracionAsistenteTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_sembrador_principal_conecta_al_asistente_y_sus_solicitudes_sin_duplicarlas(): void
    {
        config([
            'semillas.admin.email' => 'admin@example.test',
            'semillas.admin.password' => 'clave-de-prueba',
            'semillas.demo_password' => 'clave-de-prueba',
        ]);

        $this->seed(DatabaseSeeder::class);
        $asistente = Usuario::where('email', DemostracionAsistenteSeeder::CORREO)->sole();
        $this->assertSame(RolUsuario::Asistente, $asistente->rol);

        $solicitudes = SolicitudAlquiler::where('creado_por', $asistente->id)->where('origen', 'asistente');
        $originales = (clone $solicitudes)->orderBy('codigo')->pluck('id', 'codigo')->all();
        $this->assertSame(['REQ-DEMO-A1', 'REQ-DEMO-A2', 'REQ-DEMO-A3'], array_keys($originales));
        $this->assertSame(2, (clone $solicitudes)->whereNull('cliente_id')->count());
        $this->assertDatabaseHas('detalles_solicitudes_alquiler', [
            'solicitud_alquiler_id' => $originales['REQ-DEMO-A2'], 'cantidad' => 2,
        ]);

        $this->seed(DemostracionAsistenteSeeder::class);
        $this->assertSame($originales, $solicitudes->orderBy('codigo')->pluck('id', 'codigo')->all());
    }
}
