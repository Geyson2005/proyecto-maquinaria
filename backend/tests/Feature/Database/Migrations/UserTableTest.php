<?php

namespace Tests\Feature\Database\Migrations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Support\AssertsDatabaseConstraints;
use Tests\TestCase;


class UserTableTest extends TestCase
{
    use AssertsDatabaseConstraints;
    use RefreshDatabase;

    

    public function test_ca016_correo_es_unico(): void
    {
        $this->insertUserRow('repetido@example.test');

        $this->assertRejectedByDatabase(fn () => $this->insertUserRow('repetido@example.test', 'rental_manager'));
    }

    public function test_ca016_correo_es_unico_sin_distinguir_mayusculas(): void
    {
        $this->insertUserRow('Mixto@Example.Test');

        $this->assertRejectedByDatabase(fn () => $this->insertUserRow('mixto@example.test'));

        $this->assertDatabaseCount('users', 1);
    }

}