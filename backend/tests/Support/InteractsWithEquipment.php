<?php

namespace Tests\Support;

use App\Models\AvailabilityBlock;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;


trait InteractsWithEquipment
{
    protected function admin(): User
    {
        return User::factory()->admin()->create();
    }

    protected function encargado(): User
    {
        return User::factory()->rentalManager()->create();
    }

    protected function tecnico(): User
    {
        return User::factory()->technician()->create();
    }

    protected function asistente(): User
    {
        return User::factory()->assistant()->create();
    }

    
    protected function fijarHoy(string $fecha): void
    {
        $this->travelTo(Carbon::parse($fecha.' 15:00:00', 'UTC'));
    }

    
    protected function datosEquipo(?EquipmentCategory $categoria = null, array $cambios = []): array
    {
        return array_merge([
            'code' => 'EXC-001',
            'name' => 'Excavadora hidráulica 320',
            'category_id' => ($categoria ?? EquipmentCategory::factory()->create())->id,
            'brand' => 'Caterpillar',
            'model' => '320 GC',
            'serial_number' => 'CAT320-0001',
            'description' => 'Excavadora de oruga',
            'location' => 'Patio central',
            'daily_rate' => 950,
        ], $cambios);
    }


    protected function bloquear(Equipment $equipo, string $inicio, ?string $fin, string $origen = 'reserva', bool $liberado = false): AvailabilityBlock
    {
        $fabrica = AvailabilityBlock::factory()->between($inicio, $fin);

        $fabrica = match ($origen) {
            'alquiler' => $fabrica->forRental(),
            'mantenimiento' => $fabrica->forMaintenance(),
            default => $fabrica,
        };

        if ($liberado) {
            $fabrica = $fabrica->released();
        }

        return $fabrica->create(['equipment_id' => $equipo->id]);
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