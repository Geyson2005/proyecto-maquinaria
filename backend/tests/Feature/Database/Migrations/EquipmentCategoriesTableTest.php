<?php

namespace Tests\Feature\Database\Migrations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\AssertsDatabaseConstraints;
use Tests\TestCase;

class EquipmentCategoriesTableTest extends TestCase
{
    use AssertsDatabaseConstraints;
    use RefreshDatabase;

    public function test_ca050_nombre_es_unico_sin_distinguir_mayusculas(): void
    {
        $userId = $this->insertUserRow();
        DB::table('equipment_categories')->insert($this->categoryRow($userId, 'Excavadoras'));

        $this->assertRejectedByDatabase(
            fn () => DB::table('equipment_categories')->insert($this->categoryRow($userId, 'excavadoras'))
        );

        $this->assertDatabaseCount('equipment_categories', 1);
    }
}
