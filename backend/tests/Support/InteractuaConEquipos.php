<?php

namespace Tests\Support;

use App\Models\BloqueoDisponibilidad;
use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use App\Models\Usuario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

trait InteractuaConEquipos
{
    protected function administrador(): Usuario
    {
        return Usuario::factory()->administrador()->create();
    }

    protected function encargado(): Usuario
    {
        return Usuario::factory()->encargadoAlquileres()->create();
    }

    protected function tecnico(): Usuario
    {
        return Usuario::factory()->tecnico()->create();
    }

    protected function asistente(): Usuario
    {
        return Usuario::factory()->asistente()->create();
    }

    protected function fijarHoy(string $fecha): void
    {
        $this->travelTo(Carbon::parse($fecha.' 15:00:00', 'UTC'));
    }

    protected function datosEquipo(?CategoriaEquipo $categoria = null, array $cambios = []): array
    {
        return array_merge([
            'codigo' => 'EXC-001',
            'nombre' => 'Excavadora hidráulica 320',
            'categoria_id' => ($categoria ?? CategoriaEquipo::factory()->create())->id,
            'marca' => 'Caterpillar',
            'modelo' => '320 GC',
            'numero_serie' => 'CAT320-0001',
            'descripcion' => 'Excavadora de oruga',
            'ubicacion' => 'Patio central',
            'tarifa_diaria' => 950,
        ], $cambios);
    }

    protected function bloquear(Equipo $equipo, string $inicio, ?string $fin, string $origen = 'reserva', bool $liberado = false): BloqueoDisponibilidad
    {
        $fabrica = BloqueoDisponibilidad::factory()->entreFechas($inicio, $fin);

        $fabrica = match ($origen) {
            'alquiler' => $fabrica->paraAlquiler(),
            'mantenimiento' => $fabrica->paraMantenimiento(),
            default => $fabrica,
        };

        if ($liberado) {
            $fabrica = $fabrica->liberado();
        }

        return $fabrica->create(['equipo_id' => $equipo->id]);
    }

    protected function contarConsultas(callable $accion): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $accion();

        $total = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $total;
    }
}
