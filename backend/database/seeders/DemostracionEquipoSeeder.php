<?php

namespace Database\Seeders;

use App\Enums\EstadoEquipo;
use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use App\Models\HistorialEstadoEquipo;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Carga equipos de ejemplo con las categorías y estados necesarios para la demostración.
class DemostracionEquipoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemostracionEquipoSeeder solo se ejecuta en los entornos local y testing.');

            return;
        }

        $this->call(DemostracionDatosSeeder::class);

        $administracion = Usuario::query()->where('email', config('semillas.admin.email'))->firstOrFail();

        foreach ($this->detalles() as [$codigo, $nombre, $categoriaNombre, $marca, $modelo, $serie, $ubicacion, $estado, $tarifa]) {
            $existe = Equipo::query()->whereRaw('lower(codigo) = ?', [mb_strtolower($codigo)])->exists();

            if ($existe) {
                continue;
            }

            $categoria = CategoriaEquipo::query()
                ->whereRaw('lower(nombre) = ?', [mb_strtolower($categoriaNombre)])
                ->firstOrFail();

            DB::transaction(function () use ($administracion, $categoria, $codigo, $nombre, $marca, $modelo, $serie, $ubicacion, $estado, $tarifa): void {
                $equipos = new Equipo;
                $equipos->fill([
                    'codigo' => $codigo,
                    'nombre' => $nombre,
                    'categoria_id' => $categoria->id,
                    'marca' => $marca,
                    'modelo' => $modelo,
                    'numero_serie' => $serie,
                    'ubicacion' => $ubicacion,
                    'tarifa_diaria' => $tarifa,
                ]);
                $equipos->forceFill(['estado' => $estado->value, 'creado_por' => $administracion->id])->save();

                HistorialEstadoEquipo::create([
                    'equipo_id' => $equipos->id,
                    'estado_anterior' => null,
                    'estado_nuevo' => $estado->value,
                    'motivo' => 'Carga inicial de demostración',
                    'cambiado_por' => $administracion->id,
                ]);
            });
        }
    }

    private function detalles(): array
    {
        $disponible = EstadoEquipo::Disponible;

        return [
            ['EXC-001', 'Excavadora hidráulica 320', 'Excavadoras', 'Caterpillar', '320 GC', 'CAT320-0001', 'Patio central', $disponible, 950.00],
            ['EXC-002', 'Excavadora hidráulica 330', 'Excavadoras', 'Caterpillar', '330 GC', 'CAT330-0002', 'Patio central', $disponible, 1200.00],
            ['EXC-003', 'Excavadora compacta 305', 'Excavadoras', 'Caterpillar', '305 E2', 'CAT305-0003', 'Patio norte', $disponible, 600.00],
            ['RET-001', 'Retroexcavadora 416', 'Retroexcavadoras', 'Caterpillar', '416F2', 'CAT416-0001', 'Patio central', $disponible, 700.00],
            ['COM-001', 'Rodillo compactador CS54', 'Compactadoras', 'Dynapac', 'CS54', 'DYN-CS54-01', 'Patio norte', $disponible, 500.00],
            ['GEN-001', 'Generador eléctrico 100 kVA', 'Generadores eléctricos', 'Cummins', 'C100D5', 'CUM-100-0001', 'Almacén A', $disponible, 350.00],
            ['GEN-002', 'Generador eléctrico 200 kVA', 'Generadores eléctricos', 'Cummins', 'C200D5', 'CUM-200-0002', 'Almacén A', EstadoEquipo::Mantenimiento, 550.00],
            ['AND-001', 'Andamio multidireccional (lote 50 m)', 'Andamios', 'Layher', 'Allround', 'LAY-AR-0001', 'Almacén B', $disponible, 120.00],
            ['AND-002', 'Andamio tubular (lote 30 m)', 'Andamios', 'Layher', 'Blitz', 'LAY-BZ-0002', 'Almacén B', EstadoEquipo::Danado, 90.00],
            ['HER-001', 'Rotomartillo demoledor 11 kg', 'Herramientas menores', 'Bosch', 'GSH 11 E', 'BOS-GSH-0001', 'Almacén C', $disponible, 80.00],
            ['HER-002', 'Mezcladora de concreto 350 L', 'Herramientas menores', 'Imer', 'Mix 350', 'IME-MIX-0002', 'Almacén C', $disponible, 110.00],
            ['HER-003', 'Vibrador de concreto', 'Herramientas menores', 'Wacker', 'IRFU 38', 'WAC-IRFU-0003', 'Almacén C', EstadoEquipo::Inactivo, 60.00],
        ];
    }
}
