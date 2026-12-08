<?php

namespace App\Services\Rentals;

use App\Enums\EstadoAlquiler;
use App\Enums\EstadoSeguimiento;
use App\Models\Alquiler;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Availability\ServicioDisponibilidad;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Calcula el seguimiento por fechas y registra una sola notificación de atraso por alquiler.
class ServicioSeguimientoAlquiler
{
    public function __construct(
        private readonly ServicioDisponibilidad $disponibilidad,
        private readonly ServicioAuditoria $auditoria,
    ) {}

    public function diasProximoVencimiento(): int
    {
        return max(0, (int) config('maquinaria.alquileres.dias_proximo_vencimiento'));
    }

    public function estadoPara(Alquiler $alquiler): EstadoSeguimiento
    {
        return EstadoSeguimiento::resolver(
            $alquiler->estado,
            $alquiler->fecha_devolucion_prevista->toDateString(),
            $this->disponibilidad->hoy(),
            $this->diasProximoVencimiento(),
        );
    }

    public function diasAtraso(Alquiler $alquiler): int
    {
        if ($this->estadoPara($alquiler) !== EstadoSeguimiento::Atrasado) {
            return 0;
        }

        return EstadoSeguimiento::diasAtraso($alquiler->fecha_devolucion_prevista->toDateString(), $this->disponibilidad->hoy());
    }

    public function aplicarFiltro(Builder $consulta, string $seguimiento): Builder
    {
        $hoy = $this->disponibilidad->hoy();
        $limite = Carbon::parse($hoy)->addDays($this->diasProximoVencimiento())->toDateString();

        return match ($seguimiento) {
            EstadoSeguimiento::Pendiente->value => $consulta->where('estado', EstadoAlquiler::PendienteEntrega->value),
            EstadoSeguimiento::Activo->value => $consulta->where('estado', EstadoAlquiler::Activo->value)->where('fecha_devolucion_prevista', '>', $limite),
            EstadoSeguimiento::ProximoVencer->value => $consulta->where('estado', EstadoAlquiler::Activo->value)->whereBetween('fecha_devolucion_prevista', [$hoy, $limite]),
            EstadoSeguimiento::Atrasado->value => $consulta->where('estado', EstadoAlquiler::Activo->value)->where('fecha_devolucion_prevista', '<', $hoy),
            EstadoSeguimiento::Finalizado->value => $consulta->where('estado', EstadoAlquiler::Finalizado->value),
            EstadoSeguimiento::Cancelado->value => $consulta->where('estado', EstadoAlquiler::Cancelado->value),
            default => $consulta,
        };
    }

    public function marcarVencidos(): int
    {
        $hoy = $this->disponibilidad->hoy();

        $ids = Alquiler::query()
            ->where('estado', EstadoAlquiler::Activo->value)
            ->where('fecha_devolucion_prevista', '<', $hoy)
            ->whereNull('atraso_notificado_en')
            ->pluck('id');

        $marcados = 0;

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, $hoy, &$marcados): void {
                $alquiler = Alquiler::query()->whereKey($id)->lockForUpdate()->first();

                if ($alquiler === null || $alquiler->estado !== EstadoAlquiler::Activo || $alquiler->atraso_notificado_en !== null) {
                    return;
                }

                $alquiler->forceFill(['atraso_notificado_en' => now()])->save();

                $this->auditoria->registrar('alquiler.atrasado', $alquiler, null, [
                    'fecha_devolucion_prevista' => $alquiler->fecha_devolucion_prevista->toDateString(),
                    'dias_atraso' => EstadoSeguimiento::diasAtraso($alquiler->fecha_devolucion_prevista->toDateString(), $hoy),
                ]);

                $marcados++;
            });
        }

        return $marcados;
    }
}
