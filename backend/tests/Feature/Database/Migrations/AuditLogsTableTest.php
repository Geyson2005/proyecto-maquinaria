<?php

namespace Tests\Feature\Database\Migrations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\AssertsDatabaseConstraints;
use Tests\TestCase;

class AuditLogsTableTest extends TestCase
{
    use AssertsDatabaseConstraints;
    use RefreshDatabase;

    private function insertLog(?int $userId = null): int
    {
        return DB::table('audit_logs')->insertGetId([
            'user_id' => $userId,
            'action' => 'test.created',
            'entity_type' => 'test',
            'entity_id' => 1,
            'new_values' => json_encode(['campo' => 'valor']),
            'created_at' => now(),
        ]);
    }

    public function test_ca036_trigger_bloquea_la_actualizacion_de_auditoria(): void
    {
        $id = $this->insertLog();

        $this->assertRejectedByDatabase(fn () => DB::table('audit_logs')->where('id', $id)->update(['action' => 'otra']));

        $this->assertSame('test.created', DB::table('audit_logs')->where('id', $id)->value('action'));
    }

    public function test_ca036_trigger_bloquea_la_eliminacion_de_auditoria(): void
    {
        $id = $this->insertLog();

        $this->assertRejectedByDatabase(fn () => DB::table('audit_logs')->where('id', $id)->delete());

        $this->assertDatabaseHas('audit_logs', ['id' => $id]);
    }
}
