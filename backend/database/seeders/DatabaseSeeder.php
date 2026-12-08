<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            AdministradorUsuarioSeeder::class,
            DemostracionDatosSeeder::class,
            DemostracionEquipoSeeder::class,
            DemostracionSolicitudesSeeder::class,
            DemostracionAlquileresSeeder::class,
            DemostracionMantenimientosPagosSeeder::class,
            DemostracionAsistenteSeeder::class,
        ]);
    }
}