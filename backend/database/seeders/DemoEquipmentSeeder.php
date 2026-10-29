<?php

namespace Database\Seeders;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\EquipmentStatusHistory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoEquipmentSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemoEquipmentSeeder solo se ejecuta en los entornos local y testing.');

            return;
        }

        $this->call(DemoDataSeeder::class);

        $admin = User::query()->where('email', config('seeding.admin.email'))->firstOrFail();

        foreach ($this->items() as [$code, $name, $categoryName, $brand, $model, $serial, $location, $status, $rate]) {
            $exists = Equipment::query()->whereRaw('lower(code) = ?', [mb_strtolower($code)])->exists();

            if ($exists) {
                continue;
            }

            $category = EquipmentCategory::query()
                ->whereRaw('lower(name) = ?', [mb_strtolower($categoryName)])
                ->firstOrFail();

            DB::transaction(function () use ($admin, $category, $code, $name, $brand, $model, $serial, $location, $status, $rate): void {
                $equipment = new Equipment;
                $equipment->fill([
                    'code' => $code,
                    'name' => $name,
                    'category_id' => $category->id,
                    'brand' => $brand,
                    'model' => $model,
                    'serial_number' => $serial,
                    'location' => $location,
                    'daily_rate' => $rate,
                ]);
                $equipment->forceFill(['status' => $status->value, 'created_by' => $admin->id])->save();

                EquipmentStatusHistory::create([
                    'equipment_id' => $equipment->id,
                    'from_status' => null,
                    'to_status' => $status->value,
                    'reason' => 'Carga inicial de demostración',
                    'changed_by' => $admin->id,
                ]);
            });
        }
    }

    private function items(): array
    {
        $available = EquipmentStatus::Available;

        return [
            ['EXC-001', 'Excavadora hidráulica 320', 'Excavadoras', 'Caterpillar', '320 GC', 'CAT320-0001', 'Patio central', $available, 950.00],
            ['EXC-002', 'Excavadora hidráulica 330', 'Excavadoras', 'Caterpillar', '330 GC', 'CAT330-0002', 'Patio central', $available, 1200.00],
            ['EXC-003', 'Excavadora compacta 305', 'Excavadoras', 'Caterpillar', '305 E2', 'CAT305-0003', 'Patio norte', $available, 600.00],
            ['RET-001', 'Retroexcavadora 416', 'Retroexcavadoras', 'Caterpillar', '416F2', 'CAT416-0001', 'Patio central', $available, 700.00],
            ['COM-001', 'Rodillo compactador CS54', 'Compactadoras', 'Dynapac', 'CS54', 'DYN-CS54-01', 'Patio norte', $available, 500.00],
            ['GEN-001', 'Generador eléctrico 100 kVA', 'Generadores eléctricos', 'Cummins', 'C100D5', 'CUM-100-0001', 'Almacén A', $available, 350.00],
            ['GEN-002', 'Generador eléctrico 200 kVA', 'Generadores eléctricos', 'Cummins', 'C200D5', 'CUM-200-0002', 'Almacén A', EquipmentStatus::Maintenance, 550.00],
            ['AND-001', 'Andamio multidireccional (lote 50 m)', 'Andamios', 'Layher', 'Allround', 'LAY-AR-0001', 'Almacén B', $available, 120.00],
            ['AND-002', 'Andamio tubular (lote 30 m)', 'Andamios', 'Layher', 'Blitz', 'LAY-BZ-0002', 'Almacén B', EquipmentStatus::Damaged, 90.00],
            ['HER-001', 'Rotomartillo demoledor 11 kg', 'Herramientas menores', 'Bosch', 'GSH 11 E', 'BOS-GSH-0001', 'Almacén C', $available, 80.00],
            ['HER-002', 'Mezcladora de concreto 350 L', 'Herramientas menores', 'Imer', 'Mix 350', 'IME-MIX-0002', 'Almacén C', $available, 110.00],
            ['HER-003', 'Vibrador de concreto', 'Herramientas menores', 'Wacker', 'IRFU 38', 'WAC-IRFU-0003', 'Almacén C', EquipmentStatus::Inactive, 60.00],
        ];
    }
}
