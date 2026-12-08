<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditoriaRegistroControllerTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $administracion;

    private array $registros = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->administracion = Usuario::factory()->administrador()->create();
        $otro = Usuario::factory()->encargadoAlquileres()->create();
        $this->registros = [
            'inicio' => $this->insertar($this->administracion->id, 'usuario.actualizado', 'user', '2026-01-10 00:00:00'),
            'fin' => $this->insertar($this->administracion->id, 'usuario.actualizado', 'user', '2026-01-20 23:59:59'),
            'otro_usuario' => $this->insertar($otro->id, 'usuario.actualizado', 'user', '2026-01-15 12:00:00'),
            'otra_accion' => $this->insertar($this->administracion->id, 'usuario.creado', 'user', '2026-01-15 12:00:00'),

            'otra_entidad' => $this->insertar($this->administracion->id, 'usuario.actualizado', 'equipos_category', '2026-01-15 12:00:00'),
            'antes' => $this->insertar($this->administracion->id, 'usuario.actualizado', 'user', '2026-01-09 23:59:59'),
            'despues' => $this->insertar($this->administracion->id, 'usuario.actualizado', 'user', '2026-01-21 00:00:00'),
        ];
        $this->actingAs($this->administracion, 'web');
    }

    public function test_ca031_lista_auditoria_paginada_de_mas_reciente_a_mas_antigua(): void
    {
        $previos = DB::table('registros_auditoria')->count();
        $base = CarbonImmutable::parse(DB::table('registros_auditoria')->max('created_at'))->addDay();
        $ids = [];
        for ($i = 0; $i < 7; $i++) {
            $ids[] = $this->insertar($this->administracion->id, 'usuario.actualizado', 'user', $base->addMinutes($i)->format('Y-m-d H:i:s'));
        }
        $primera = $this->getJson('/api/v1/auditoria?per_page=3&page=1');
        $primera->assertOk()->assertJsonPath('meta.total', $previos + 7)
            ->assertJsonPath('meta.current_page', 1)->assertJsonPath('meta.per_page', 3)
            ->assertJsonCount(3, 'data')->assertJsonStructure(['links' => ['next', 'prev']]);
        $this->assertSame([$ids[6], $ids[5], $ids[4]], array_map('intval', array_column($primera->json('data'), 'id')));

        $segunda = $this->getJson('/api/v1/auditoria?per_page=3&page=2');
        $segunda->assertOk()->assertJsonPath('meta.total', $previos + 7)
            ->assertJsonPath('meta.current_page', 2)->assertJsonCount(3, 'data');
        $this->assertSame([$ids[3], $ids[2], $ids[1]], array_map('intval', array_column($segunda->json('data'), 'id')));
    }

    public function test_ca032_filtra_auditoria_por_usuario(): void
    {
        $this->comprobarResultados(['usuario_id' => $this->administracion->id], ['inicio', 'fin', 'otra_accion', 'otra_entidad', 'antes', 'despues']);
    }

    public function test_ca032_filtra_auditoria_por_accion(): void
    {
        $this->comprobarResultados(['accion' => 'usuario.actualizado'], ['inicio', 'fin', 'otro_usuario', 'otra_entidad', 'antes', 'despues']);
    }

    public function test_ca032_filtra_auditoria_por_entidad(): void
    {
        $this->comprobarResultados(['tipo_entidad' => 'user'], ['inicio', 'fin', 'otro_usuario', 'otra_accion', 'antes', 'despues']);
    }

    public function test_ca032_filtra_auditoria_por_rango_de_fechas(): void
    {
        $this->comprobarResultados(['desde' => '2026-01-10', 'hasta' => '2026-01-20'], ['inicio', 'fin', 'otro_usuario', 'otra_accion', 'otra_entidad']);
    }

    public function test_ca032_combina_todos_los_filtros_de_auditoria(): void
    {
        $this->comprobarResultados([
            'usuario_id' => $this->administracion->id, 'accion' => 'usuario.actualizado', 'tipo_entidad' => 'user',
            'desde' => '2026-01-10', 'hasta' => '2026-01-20',
        ], ['inicio', 'fin']);
    }

    private function insertar(int $usuario, string $accion, string $entidad, string $fecha): int
    {
        return (int) DB::table('registros_auditoria')->insertGetId([
            'usuario_id' => $usuario, 'accion' => $accion, 'tipo_entidad' => $entidad,
            'entidad_id' => 1, 'created_at' => $fecha,
        ]);
    }

    private function comprobarResultados(array $filtros, array $esperados): void
    {
        $respuesta = $this->getJson('/api/v1/auditoria?'.http_build_query(['per_page' => 100] + $filtros));
        $respuesta->assertOk()->assertJsonCount(count($esperados), 'data')
            ->assertJsonStructure(['data' => ['*' => ['id']]]);
        $recibidos = array_map('intval', array_column($respuesta->json('data'), 'id'));
        $idsEsperados = array_map(fn (string $nombre): int => $this->registros[$nombre], $esperados);
        sort($recibidos);
        sort($idsEsperados);
        $this->assertSame($idsEsperados, $recibidos);
    }
}
