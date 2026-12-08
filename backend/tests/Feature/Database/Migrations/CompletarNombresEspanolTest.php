<?php

namespace Tests\Feature\Database\Migrations;

use App\Models\Alquiler;
use App\Models\BloqueoDisponibilidad;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CompletarNombresEspanolTest extends TestCase
{
    use RefreshDatabase;

    public function test_actualiza_la_base_anterior_sin_perder_registros_ni_reiniciar_codigos(): void
    {
        $usuario = Usuario::factory()->create();
        $alquiler = Alquiler::factory()->create(['origen_monto' => 'calculado']);
        $bloqueo = BloqueoDisponibilidad::factory()->create();
        $registro = RegistroAuditoria::create([
            'usuario_id' => $usuario->id,
            'accion' => 'prueba.migracion',
            'tipo_entidad' => 'alquiler',
            'entidad_id' => $alquiler->id,
            'valores_nuevos' => ['rental_code' => $alquiler->codigo],
            'agente_usuario' => 'Navegador de prueba',
        ]);
        $contenido = DB::table('registros_auditoria')->where('id', $registro->id)->value('valores_nuevos');
        $primero = (int) DB::selectOne("SELECT nextval('secuencia_codigos_alquileres') AS numero")->numero;
        $migracion = require database_path('migrations/2026_11_10_145843_completar_nombres_espanol_del_sistema.php');
        $migracion->down();
        $this->assertTrue(Schema::hasColumn('registros_auditoria', 'user_id'));
        $this->assertSame('calculated', DB::table('alquileres')->where('id', $alquiler->id)->value('origen_monto'));
        $segundo = (int) DB::selectOne("SELECT nextval('rental_code_seq') AS numero")->numero;

        $migracion->up();

        $this->assertSame($usuario->id, $registro->fresh()->usuario_id);
        $this->assertSame('Navegador de prueba', $registro->fresh()->agente_usuario);
        $this->assertSame($contenido, DB::table('registros_auditoria')->where('id', $registro->id)->value('valores_nuevos'));
        $this->assertSame('calculado', $alquiler->fresh()->origen_monto);
        $this->assertNotNull($bloqueo->fresh()->getAttribute('periodo'));
        $this->assertFalse(Schema::hasColumn('bloqueos_disponibilidad', 'period'));
        $tercero = (int) DB::selectOne("SELECT nextval('secuencia_codigos_alquileres') AS numero")->numero;
        $this->assertSame([$primero + 1, $segundo + 1], [$segundo, $tercero]);
    }
}
