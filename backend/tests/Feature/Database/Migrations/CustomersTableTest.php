<?php

namespace Tests\Feature\Database\Migrations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\AssertsDatabaseConstraints;
use Tests\TestCase;

class CustomersTableTest extends TestCase
{
    use AssertsDatabaseConstraints;
    use RefreshDatabase;

    public function test_ca038_documento_es_unico_por_tipo_y_numero(): void
    {
        $userId = $this->insertUserRow();
        DB::table('customers')->insert($this->customerRow($userId));

        $this->assertRejectedByDatabase(fn () => DB::table('customers')->insert($this->customerRow($userId)));

        DB::table('customers')->insert($this->customerRow($userId, ['document_type' => 'ce']));

        $this->assertDatabaseCount('customers', 2);
    }
}
