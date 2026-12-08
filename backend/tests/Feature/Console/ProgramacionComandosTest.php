<?php

namespace Tests\Feature\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ProgramacionComandosTest extends TestCase
{
    public function test_las_tareas_programadas_apuntan_a_comandos_existentes(): void
    {
        $this->artisan('schedule:list')->assertSuccessful();
        $comandos = Artisan::all();
        $eventos = app(Schedule::class)->events();
        foreach (['reservas:vencer', 'alquileres:marcar-atrasados'] as $nombre) {
            $this->assertArrayHasKey($nombre, $comandos);
            $this->assertNotEmpty($comandos[$nombre]->getDescription());
            $this->assertTrue(collect($eventos)->contains(fn ($evento) => str_contains($evento->command, $nombre)));
        }
        foreach (['reservas:expire', 'alquileres:mark-overdue', 'alquileres:mark-atrasado'] as $anterior) {
            $this->assertArrayHasKey($anterior, $comandos);
        }
    }
}
