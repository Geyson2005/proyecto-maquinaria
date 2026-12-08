<?php

namespace Database\Seeders;

use App\Enums\EstadoAlquiler;
use App\Models\Alquiler;
use App\Models\BloqueoDisponibilidad;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\Incidencia;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Prepara alquileres de ejemplo para revisar entregas, devoluciones y seguimiento.
class DemostracionAlquileresSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemostracionAlquileresSeeder solo se ejecuta en los entornos local y testing.');

            return;
        }

        // Garantiza usuarios, clientes, categorías y equipos de demostración (es repetible).
        $this->call(DemostracionEquipoSeeder::class);

        $encargado = Usuario::query()->where('email', 'encargado@maquinaria.test')->firstOrFail();

        $clienteA = Cliente::query()->where('tipo_documento', 'ruc')->where('numero_documento', '20000000001')->firstOrFail();
        $clienteB = Cliente::query()->where('tipo_documento', 'ruc')->where('numero_documento', '20000000002')->firstOrFail();

        $excavadora = Equipo::query()->where('codigo', 'EXC-001')->firstOrFail();
        $excavadoraDos = Equipo::query()->where('codigo', 'EXC-002')->firstOrFail();
        $retroexcavadora = Equipo::query()->where('codigo', 'RET-001')->firstOrFail();
        $rodillo = Equipo::query()->where('codigo', 'COM-001')->firstOrFail();

        // Pendiente de entrega.
        $this->crear('ALQ-DEMO-1', $clienteA, 10, 14, $excavadora, EstadoAlquiler::PendienteEntrega, $encargado);
        // Activo, vence mañana: «Próximo a vencer».
        $this->crear('ALQ-DEMO-2', $clienteB, -3, 1, $excavadoraDos, EstadoAlquiler::Activo, $encargado);
        // Activo, venció hace 3 días: «Vencido».
        $this->crear('ALQ-DEMO-3', $clienteA, -10, -3, $retroexcavadora, EstadoAlquiler::Activo, $encargado);
        // Finalizado: devuelto en buen estado.
        $this->crear('ALQ-DEMO-4', $clienteB, -12, -5, $rodillo, EstadoAlquiler::Finalizado, $encargado);

        $this->crearIncidencia($encargado, [$excavadora->id, $excavadoraDos->id, $retroexcavadora->id, $rodillo->id]);
    }

    private function crear(string $codigo, Cliente $cliente, int $inicio, int $fin, Equipo $equipo, EstadoAlquiler $estado, Usuario $actor): void
    {
        if (Alquiler::query()->where('codigo', $codigo)->exists()) {
            return;
        }

        DB::transaction(function () use ($codigo, $cliente, $inicio, $fin, $equipo, $estado, $actor): void {
            $desde = now()->addDays($inicio)->toDateString();
            $hasta = now()->addDays($fin)->toDateString();

            $alquiler = new Alquiler;
            $alquiler->fill([
                'cliente_id' => $cliente->id,
                'fecha_inicio' => $desde,
                'fecha_devolucion_prevista' => $hasta,
                'monto_total' => 1500,
            ]);
            $alquiler->forceFill([
                'codigo' => $codigo,
                'estado' => $estado->value,
                'origen_monto' => Alquiler::MONTO_MANUAL,
                'completado_en' => $estado === EstadoAlquiler::Finalizado ? now() : null,
                'creado_por' => $actor->id,
            ])->save();

            $detalle = $alquiler->detalles()->make(['equipo_id' => $equipo->id]);
            $detalle->forceFill(
                match ($estado) {
                    EstadoAlquiler::Activo => [
                        'estado' => 'entregado',
                        'fecha_entrega' => $desde,
                    ],
                    EstadoAlquiler::Finalizado => [
                        'estado' => 'devuelto',
                        'fecha_entrega' => $desde,
                        'fecha_devolucion' => $hasta,
                    ],
                    default => [
                        'estado' => 'pendiente_entrega',
                    ],
                }
            )->save();

            BloqueoDisponibilidad::create([
                'equipo_id' => $equipo->id,
                'fecha_inicio' => $desde,
                'fecha_fin' => $hasta,
                'detalle_alquiler_id' => $detalle->id,
                'liberado_en' => $estado === EstadoAlquiler::Finalizado ? now() : null,
                'motivo_liberacion' => $estado === EstadoAlquiler::Finalizado ? 'Equipo devuelto' : null,
            ]);

            if ($estado === EstadoAlquiler::PendienteEntrega) {
                return;
            }

            $entrega = $alquiler->entregas()->make(['fecha_entrega' => $desde, 'nombre_receptor' => 'Representante del cliente']);
            $entrega->forceFill(['entregado_por' => $actor->id])->save();

            $lineaEntrega = $entrega->detalles()->make(['condicion' => 'bueno', 'accesorios' => 'Accesorios estándar']);
            $lineaEntrega->forceFill(['detalle_alquiler_id' => $detalle->id])->save();

            if ($estado === EstadoAlquiler::Activo) {
                $equipo->forceFill(['estado' => 'alquilado'])->save();

                return;
            }

            $devolucion = $alquiler->devoluciones()->make(['fecha_devolucion' => $hasta]);
            $devolucion->forceFill(['registrado_por' => $actor->id])->save();

            $lineaDevolucion = $devolucion->detalles()->make(['condicion' => 'bueno', 'resultado' => 'bueno']);
            $lineaDevolucion->forceFill(['detalle_alquiler_id' => $detalle->id])->save();
        });
    }

    private function crearIncidencia(Usuario $reportante, array $excluidos): void
    {
        if (Incidencia::query()->where('codigo', 'INC-DEMO-1')->exists()) {
            return;
        }

        $equipo = Equipo::query()->whereNotIn('id', $excluidos)->orderBy('id')->firstOrFail();

        $incidencia = new Incidencia;
        $incidencia->fill([
            'equipo_id' => $equipo->id,
            'tipo' => 'dano',
            'gravedad' => 'media',
            'descripcion' => 'Fuga de aceite en el brazo hidráulico',
        ]);
        $incidencia->forceFill([
            'codigo' => 'INC-DEMO-1',
            'estado' => 'abierta',
            'origen' => Incidencia::SOURCE_MANUAL,
            'reportado_por' => $reportante->id,
        ])->save();
    }
}
