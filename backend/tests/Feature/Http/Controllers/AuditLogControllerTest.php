<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditLogControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private array $registros = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $otro = User::factory()->rentalManager()->create();
        $this->registros = [
            'inicio' => $this->insertar($this->admin->id, 'user.updated', 'user', '2026-01-10 00:00:00'),
            'fin' => $this->insertar($this->admin->id, 'user.updated', 'user', '2026-01-20 23:59:59'),
            'otro_usuario' => $this->insertar($otro->id, 'user.updated', 'user', '2026-01-15 12:00:00'),
            'otra_accion' => $this->insertar($this->admin->id, 'user.created', 'user', '2026-01-15 12:00:00'),
            
            'otra_entidad' => $this->insertar($this->admin->id, 'user.updated', 'equipment_category', '2026-01-15 12:00:00'),
            'antes' => $this->insertar($this->admin->id, 'user.updated', 'user', '2026-01-09 23:59:59'),
            'despues' => $this->insertar($this->admin->id, 'user.updated', 'user', '2026-01-21 00:00:00'),
        ];
        $this->actingAs($this->admin, 'web');
    }

    public function test_ca031_lista_auditoria_paginada_de_mas_reciente_a_mas_antigua(): void
    {
        $previos = DB::table('audit_logs')->count();
        $base = CarbonImmutable::parse(DB::table('audit_logs')->max('created_at'))->addDay();
        $ids = [];
        for ($i = 0; $i < 7; $i++) {
            $ids[] = $this->insertar($this->admin->id, 'user.updated', 'user', $base->addMinutes($i)->format('Y-m-d H:i:s'));
        }
        $primera = $this->getJson('/api/v1/audit-logs?per_page=3&page=1');
        $primera->assertOk()->assertJsonPath('meta.total', $previos + 7)
            ->assertJsonPath('meta.current_page', 1)->assertJsonPath('meta.per_page', 3)
            ->assertJsonCount(3, 'data')->assertJsonStructure(['links' => ['next', 'prev']]);
        $this->assertSame([$ids[6], $ids[5], $ids[4]], array_map('intval', array_column($primera->json('data'), 'id')));

        $segunda = $this->getJson('/api/v1/audit-logs?per_page=3&page=2');
        $segunda->assertOk()->assertJsonPath('meta.total', $previos + 7)
            ->assertJsonPath('meta.current_page', 2)->assertJsonCount(3, 'data');
        $this->assertSame([$ids[3], $ids[2], $ids[1]], array_map('intval', array_column($segunda->json('data'), 'id')));
    }

    public function test_ca032_filtra_auditoria_por_usuario(): void
    {
        $this->comprobarResultados(['user_id' => $this->admin->id], ['inicio', 'fin', 'otra_accion', 'otra_entidad', 'antes', 'despues']);
    }

    public function test_ca032_filtra_auditoria_por_accion(): void
    {
        $this->comprobarResultados(['action' => 'user.updated'], ['inicio', 'fin', 'otro_usuario', 'otra_entidad', 'antes', 'despues']);
    }

    public function test_ca032_filtra_auditoria_por_entidad(): void
    {
        $this->comprobarResultados(['entity_type' => 'user'], ['inicio', 'fin', 'otro_usuario', 'otra_accion', 'antes', 'despues']);
    }

    public function test_ca032_filtra_auditoria_por_rango_de_fechas(): void
    {
        $this->comprobarResultados(['from' => '2026-01-10', 'to' => '2026-01-20'], ['inicio', 'fin', 'otro_usuario', 'otra_accion', 'otra_entidad']);
    }

    public function test_ca032_combina_todos_los_filtros_de_auditoria(): void
    {
        $this->comprobarResultados([
            'user_id' => $this->admin->id, 'action' => 'user.updated', 'entity_type' => 'user',
            'from' => '2026-01-10', 'to' => '2026-01-20',
        ], ['inicio', 'fin']);
    }

    private function insertar(int $usuario, string $accion, string $entidad, string $fecha): int
    {
        return (int) DB::table('audit_logs')->insertGetId([
            'user_id' => $usuario, 'action' => $accion, 'entity_type' => $entidad,
            'entity_id' => 1, 'created_at' => $fecha,
        ]);
    }

    private function comprobarResultados(array $filtros, array $esperados): void
    {
        $response = $this->getJson('/api/v1/audit-logs?'.http_build_query(['per_page' => 100] + $filtros));
        $response->assertOk()->assertJsonCount(count($esperados), 'data')
            ->assertJsonStructure(['data' => ['*' => ['id']]]);
        $recibidos = array_map('intval', array_column($response->json('data'), 'id'));
        $idsEsperados = array_map(fn (string $nombre): int => $this->registros[$nombre], $esperados);
        sort($recibidos);
        sort($idsEsperados);
        $this->assertSame($idsEsperados, $recibidos);
    }
}