<?php

namespace Database\Seeders;

use App\Enums\EstadoSolicitud;
use App\Enums\OrigenSolicitud;
use App\Models\CategoriaEquipo;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\SolicitudAlquiler;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Prepara solicitudes y reservas de ejemplo para mostrar sus etapas.
class DemostracionSolicitudesSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemostracionSolicitudesSeeder solo se ejecuta en los entornos local y testing.');

            return;
        }

        // Garantiza usuarios, clientes, categorías y equipos de demostración (es repetible).
        $this->call(DemostracionEquipoSeeder::class);

        $administracion = Usuario::query()->where('email', config('semillas.admin.email'))->firstOrFail();
        $encargado = Usuario::query()->where('email', 'encargado@maquinaria.test')->firstOrFail();

        $clienteA = Cliente::query()->where('tipo_documento', 'ruc')->where('numero_documento', '20000000001')->firstOrFail();
        $clienteB = Cliente::query()->where('tipo_documento', 'ruc')->where('numero_documento', '20000000002')->firstOrFail();

        $excavadora = Equipo::query()->where('codigo', 'EXC-001')->firstOrFail();
        $excavadoraDos = Equipo::query()->where('codigo', 'EXC-002')->firstOrFail();
        $retroexcavadora = Equipo::query()->where('codigo', 'RET-001')->firstOrFail();
        $rodillo = Equipo::query()->where('codigo', 'COM-001')->firstOrFail();
        $generadores = CategoriaEquipo::query()->whereRaw('lower(nombre) = ?', ['generadores eléctricos'])->firstOrFail();

        $this->crear('REQ-DEMO-1', $clienteA, EstadoSolicitud::Pendiente, 15, [['equipo_id' => $excavadora->id]], $encargado);
        $this->crear('REQ-DEMO-2', $clienteB, EstadoSolicitud::Pendiente, 20, [['categoria_id' => $generadores->id, 'cantidad' => 1]], $encargado);
        $this->crear('REQ-DEMO-3', $clienteA, EstadoSolicitud::Aprobada, 30, [
            ['equipo_id' => $excavadoraDos->id],
            ['equipo_id' => $retroexcavadora->id],
        ], $encargado, $administracion);
        $this->crear('REQ-DEMO-4', $clienteB, EstadoSolicitud::Rechazada, 40, [['equipo_id' => $rodillo->id]], $encargado, $administracion, 'Sin disponibilidad en el periodo');
    }

    private function crear(
        string $codigo,
        Cliente $cliente,
        EstadoSolicitud $estado,
        int $diasDesdeHoy,
        array $detalles,
        Usuario $creador,
        ?Usuario $decisor = null,
        ?string $motivo = null,
    ): void {
        if (SolicitudAlquiler::query()->where('codigo', $codigo)->exists()) {
            return;
        }

        DB::transaction(function () use ($codigo, $cliente, $estado, $diasDesdeHoy, $detalles, $creador, $decisor, $motivo): void {
            $solicitud = new SolicitudAlquiler;
            $solicitud->fill([
                'cliente_id' => $cliente->id,
                'inicio_solicitado' => now()->addDays($diasDesdeHoy)->toDateString(),
                'fin_solicitado' => now()->addDays($diasDesdeHoy + 4)->toDateString(),
                'notas' => 'Solicitud de demostración',
            ]);
            $solicitud->forceFill([
                'codigo' => $codigo,
                'estado' => $estado->value,
                'origen' => OrigenSolicitud::Interno->value,
                'creado_por' => $creador->id,
                'decidido_por' => $decisor?->id,
                'decidido_en' => $decisor === null ? null : now(),
                'motivo_decision' => $motivo,
            ])->save();

            foreach ($detalles as $detalle) {
                $solicitud->detalles()->create($detalle);
            }
        });
    }
}
