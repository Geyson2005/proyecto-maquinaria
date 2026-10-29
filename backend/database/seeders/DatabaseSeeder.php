<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * AdminUserSeeder crea el primer administrador desde las variables SEED_*.
     * DemoDataSeeder solo actúa en los entornos local y testing.
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            DemoDataSeeder::class,
            DemoEquipmentSeeder::class,
        ]);
    }
}
