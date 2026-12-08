<?php

namespace Database\Seeders;

use App\Enums\EstadoMantenimiento;
use App\Enums\MetodoPago;
use App\Enums\RolUsuario;
use App\Enums\TipoMantenimiento;
use App\Models\Alquiler;
use App\Models\BloqueoDisponibilidad;
use App\Models\Equipo;
use App\Models\Incidencia;
use App\Models\Mantenimiento;
use App\Models\Pago;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemostracionMantenimientosPagosSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemostracionMantenimientosPagosSeeder solo se ejecuta en los entornos local y testing.');

            return;
        }

        // Garantiza usuarios, equipos y alquileres de demostración (es repetible).
        $this->call(DemostracionAlquileresSeeder::class);

        $administrador = Usuario::query()->where('email', config('semillas.admin.email'))->firstOrFail();
        $encargado = Usuario::query()->where('email', 'encargado@maquinaria.test')->firstOrFail();
        $tecnico = Usuario::query()
            ->where('rol', RolUsuario::TecnicoMantenimiento->value)
            ->where('esta_activo', true)
            ->orderBy('id')
            ->first() ?? $administrador;

        $this->sembrarMantenimientos($administrador, $tecnico);
        $this->sembrarPagos($administrador, $encargado);
    }

    private function sembrarMantenimientos(Usuario $creador, Usuario $tecnico): void
    {
        $ocupados = Alquiler::query()->with('detalles')->get()
            ->flatMap(fn (Alquiler $alquiler) => $alquiler->detalles->pluck('equipo_id'))
            ->all();
        $conIncidencia = Incidencia::query()->where('codigo', 'INC-DEMO-1')->value('equipo_id');

        $libres = Equipo::query()
            ->whereNotIn('id', array_filter([...$ocupados, $conIncidencia]))
            ->orderByRaw("(estado = 'disponible') desc")
            ->orderBy('id')
            ->limit(3)
            ->get();

        if ($libres->count() < 3) {
            $this->command?->warn('No hay equipos suficientes para los mantenimientos de demostración.');

            return;
        }

        $this->mantenimiento('MTO-DEMO-1', $libres[0], TipoMantenimiento::Preventivo, EstadoMantenimiento::Programado, 7, 8, $creador, $tecnico);
        $this->mantenimiento('MTO-DEMO-2', $libres[1], TipoMantenimiento::Correctivo, EstadoMantenimiento::EnCurso, -1, 2, $creador, $tecnico);
        $this->mantenimiento('MTO-DEMO-3', $libres[2], TipoMantenimiento::Preventivo, EstadoMantenimiento::Completado, -20, -19, $creador, $tecnico, 60);
    }

    private function mantenimiento(
        string $codigo,
        Equipo $equipo,
        TipoMantenimiento $tipo,
        EstadoMantenimiento $estado,
        int $inicio,
        int $fin,
        Usuario $creador,
        Usuario $tecnico,
        ?int $diasHastaLaProxima = null,
    ): void {
        if (Mantenimiento::query()->where('codigo', $codigo)->exists()) {
            return;
        }

        DB::transaction(function () use ($codigo, $equipo, $tipo, $estado, $inicio, $fin, $creador, $tecnico, $diasHastaLaProxima): void {
            $desde = now()->addDays($inicio)->toDateString();
            $hasta = now()->addDays($fin)->toDateString();

            $mantenimiento = new Mantenimiento;
            $mantenimiento->fill([
                'equipo_id' => $equipo->id,
                'tipo' => $tipo->value,
                'fecha_inicio' => $desde,
                'fecha_fin' => $hasta,
                'descripcion' => 'Mantenimiento de demostración',
                'tecnico_id' => $tecnico->id,
            ]);
            $mantenimiento->forceFill([
                'codigo' => $codigo,
                'estado' => $estado->value,
                'iniciado_en' => $estado === EstadoMantenimiento::Programado ? null : now()->addDays($inicio),
                'completado_en' => $estado === EstadoMantenimiento::Completado ? now()->addDays($fin) : null,
                'notas_cierre' => $estado === EstadoMantenimiento::Completado ? 'Mantenimiento realizado sin novedades' : null,
                'fecha_proximo_mantenimiento' => $diasHastaLaProxima === null ? null : now()->addDays($diasHastaLaProxima)->toDateString(),
                'creado_por' => $creador->id,
            ])->save();

            BloqueoDisponibilidad::create([
                'equipo_id' => $equipo->id,
                'fecha_inicio' => $desde,
                'fecha_fin' => $hasta,
                'mantenimiento_id' => $mantenimiento->id,
                'liberado_en' => $estado === EstadoMantenimiento::Completado ? now() : null,
                'motivo_liberacion' => $estado === EstadoMantenimiento::Completado ? 'Mantenimiento completado' : null,
            ]);

            if ($estado === EstadoMantenimiento::EnCurso) {
                $equipo->forceFill(['estado' => 'mantenimiento'])->save();
            }
        });
    }

    private function sembrarPagos(Usuario $administrador, Usuario $encargado): void
    {
        $alquilerDos = Alquiler::query()->where('codigo', 'ALQ-DEMO-2')->firstOrFail();
        $alquilerTres = Alquiler::query()->where('codigo', 'ALQ-DEMO-3')->firstOrFail();
        $alquilerCuatro = Alquiler::query()->where('codigo', 'ALQ-DEMO-4')->firstOrFail();

        // ALQ-DEMO-2: un pago vigente y otro anulado (el saldo solo descuenta el vigente).
        $this->pago('PAG-DEMO-1', $alquilerDos, '500.00', MetodoPago::Efectivo, null, 2, $encargado);
        $this->pago('PAG-DEMO-2', $alquilerDos, '300.00', MetodoPago::Transferencia, 'OP-778899', 1, $encargado, $administrador, 'Registrado por error');
        // ALQ-DEMO-3: pago parcial. ALQ-DEMO-4: pagado por completo.
        $this->pago('PAG-DEMO-3', $alquilerCuatro, '1500.00', MetodoPago::Tarjeta, null, 6, $encargado);
        $this->pago('PAG-DEMO-4', $alquilerTres, '1000.00', MetodoPago::Transferencia, 'OP-445566', 4, $encargado);
    }

    private function pago(
        string $codigo,
        Alquiler $alquiler,
        string $monto,
        MetodoPago $metodo,
        ?string $referencia,
        int $diasAtras,
        Usuario $creador,
        ?Usuario $anulador = null,
        ?string $motivo = null,
    ): void {
        if (Pago::query()->where('codigo', $codigo)->exists()) {
            return;
        }

        $pago = new Pago;
        $pago->fill([
            'monto' => $monto,
            'metodo' => $metodo->value,
            'fecha_pago' => now()->subDays($diasAtras)->toDateString(),
            'referencia' => $referencia,
        ]);
        $pago->forceFill([
            'codigo' => $codigo,
            'alquiler_id' => $alquiler->id,
            'estado' => $anulador === null ? 'vigente' : 'anulado',
            'anulado_en' => $anulador === null ? null : now(),
            'anulado_por' => $anulador?->id,
            'motivo_anulacion' => $motivo,
            'creado_por' => $creador->id,
        ])->save();
    }
}
