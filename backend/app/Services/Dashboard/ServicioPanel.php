<?php

namespace App\Services\Dashboard;

use App\Enums\EstadoEquipo;
use App\Enums\RolUsuario;
use App\Models\BloqueoDisponibilidad;
use App\Models\Equipo;
use App\Models\Incidencia;
use App\Models\Mantenimiento;
use App\Models\Pago;
use App\Models\Alquiler;
use App\Models\DetalleAlquiler;
use App\Models\Usuario;
use App\Services\Availability\ServicioDisponibilidad;
use App\Services\Rentals\ServicioSeguimientoAlquiler;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ServicioPanel
{
    public function __construct(
        private readonly ServicioDisponibilidad $disponibilidad,
        private readonly ServicioSeguimientoAlquiler $seguimiento,
    ) {}

    public function construir(Usuario $usuario, ?string $desde = null, ?string $hasta = null): array
    {
        $hoy = $this->disponibilidad->hoy();
        $desde ??= Carbon::parse($hoy)->startOfMonth()->toDateString();
        $hasta ??= Carbon::parse($hoy)->endOfMonth()->toDateString();

        $datos = [
            'generado_en' => $hoy,
            'periodo' => ['desde' => $desde, 'hasta' => $hasta],
            'equipos' => $this->equipos($hoy),
        ];

        if ($usuario->tieneRol(RolUsuario::Administrador, RolUsuario::EncargadoAlquileres)) {
            $datos['alquileres'] = $this->alquileres();
            $datos['pagos'] = $this->pagos($desde, $hasta);
        }

        if ($usuario->tieneRol(RolUsuario::Administrador, RolUsuario::TecnicoMantenimiento)) {
            $datos['mantenimiento'] = $this->mantenimiento($hoy);
        }

        return $datos;
    }

    private function equipos(string $hoy): array
    {
        $cantidades = Equipo::query()->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado');

        $reservado = BloqueoDisponibilidad::query()
            ->activo()
            ->join('equipos', 'equipos.id', '=', 'bloqueos_disponibilidad.equipo_id')
            ->where('equipos.estado', EstadoEquipo::Disponible->value)
            ->where(function ($consulta): void {
                $consulta->whereNotNull('bloqueos_disponibilidad.detalle_reserva_id')
                    ->orWhereIn('bloqueos_disponibilidad.detalle_alquiler_id', DetalleAlquiler::query()->select('id')->where('estado', 'pendiente_entrega'));
            })
            ->whereRaw('bloqueos_disponibilidad.periodo @> ?::date', [$hoy])
            ->distinct()
            ->count('bloqueos_disponibilidad.equipo_id');

        $filas = [];

        foreach (EstadoEquipo::cases() as $estado) {
            $cantidad = (int) ($cantidades[$estado->value] ?? 0);

            if ($estado === EstadoEquipo::Disponible) {
                $filas[] = ['estado' => 'disponible', 'etiqueta' => $estado->etiqueta(), 'cantidad' => max(0, $cantidad - $reservado)];
                $filas[] = ['estado' => 'reservado', 'etiqueta' => 'Reservado', 'cantidad' => $reservado];

                continue;
            }

            $filas[] = ['estado' => $estado->value, 'etiqueta' => $estado->etiqueta(), 'cantidad' => $cantidad];
        }

        return ['total' => (int) $cantidades->sum(), 'por_estado' => $filas];
    }

    private function alquileres(): array
    {
        return [
            'pendiente_entrega' => Alquiler::query()->pendienteEntrega()->count(),
            'activo' => Alquiler::query()->activo()->count(),
            'proximo_vencer' => $this->seguimiento->aplicarFiltro(Alquiler::query(), 'proximo_vencer')->count(),
            'atrasado' => $this->seguimiento->aplicarFiltro(Alquiler::query(), 'atrasado')->count(),
        ];
    }

    private function pagos(string $desde, string $hasta): array
    {
        $filas = DB::select(<<<'SQL'
select r.id, r.codigo, c.nombre as cliente, r.monto_total,
       coalesce(sum(p.monto) filter (where p.estado = 'vigente'), 0) as pagado
from alquileres r
join clientes c on c.id = r.cliente_id
left join pagos p on p.alquiler_id = r.id
where r.estado <> 'cancelado'
group by r.id, r.codigo, c.nombre, r.monto_total
having r.monto_total - coalesce(sum(p.monto) filter (where p.estado = 'vigente'), 0) > 0
order by (r.monto_total - coalesce(sum(p.monto) filter (where p.estado = 'vigente'), 0)) desc, r.id
SQL);

        $porCobrar = 0;
        $lista = [];

        foreach ($filas as $fila) {
            $total = (int) round(((float) $fila->monto_total) * 100);
            $pagado = (int) round(((float) $fila->pagado) * 100);
            $porCobrar += $total - $pagado;

            if (count($lista) < 10) {
                $lista[] = [
                    'alquiler_id' => $fila->id,
                    'codigo' => $fila->codigo,
                    'cliente' => $fila->cliente,
                    'monto_total' => $this->formatearMonto($total),
                    'total_pagado' => $this->formatearMonto($pagado),
                    'saldo' => $this->formatearMonto($total - $pagado),
                ];
            }
        }

        $cobrado = Pago::query()->vigente()->whereBetween('fecha_pago', [$desde, $hasta]);

        return [
            'total_por_cobrar' => $this->formatearMonto($porCobrar),
            'alquileres_con_saldo' => count($filas),
            'pendientes' => $lista,
            'cobrado_en_periodo' => $this->formatearMonto((int) round(((float) (clone $cobrado)->sum('monto')) * 100)),
            'pagos_en_periodo' => (clone $cobrado)->count(),
        ];
    }

    private function mantenimiento(string $hoy): array
    {
        $activo = Mantenimiento::query()
            ->activo()
            ->with(['equipos:id,codigo,nombre', 'tecnico:id,nombre'])
            ->orderBy('fecha_inicio')
            ->orderBy('id')
            ->limit(10)
            ->get()
            ->map(fn (Mantenimiento $mantenimiento) => [
                'id' => $mantenimiento->id,
                'codigo' => $mantenimiento->codigo,
                'equipos' => ['id' => $mantenimiento->equipos->id, 'codigo' => $mantenimiento->equipos->codigo, 'nombre' => $mantenimiento->equipos->nombre],
                'tipo' => $mantenimiento->tipo->value,
                'etiqueta_tipo' => $mantenimiento->tipo->etiqueta(),
                'estado' => $mantenimiento->estado->value,
                'etiqueta_estado' => $mantenimiento->estado->etiqueta(),
                'fecha_inicio' => $mantenimiento->fecha_inicio->toDateString(),
                'fecha_fin' => $mantenimiento->fecha_fin?->toDateString(),
                'tecnico' => $mantenimiento->tecnico?->nombre,
            ])
            ->all();

        $limite = Carbon::parse($hoy)->addDays(30)->toDateString();

        // La última mantención preventiva completada de cada equipo define su próxima fecha programada.
        $proximos = collect(DB::select(<<<'SQL'
select distinct on (m.equipo_id) m.equipo_id, e.codigo, e.nombre, m.fecha_proximo_mantenimiento
from mantenimientos m
join equipos e on e.id = m.equipo_id
where m.estado = 'completado' and m.tipo = 'preventivo'
order by m.equipo_id, m.completado_en desc
SQL))
            ->filter(fn ($fila) => $fila->fecha_proximo_mantenimiento !== null && $fila->fecha_proximo_mantenimiento <= $limite)
            ->sortBy('fecha_proximo_mantenimiento')
            ->take(10)
            ->map(fn ($fila) => [
                'equipo_id' => $fila->equipo_id,
                'codigo' => $fila->codigo,
                'nombre' => $fila->nombre,
                'fecha_proximo_mantenimiento' => $fila->fecha_proximo_mantenimiento,
            ])
            ->values()
            ->all();

        return [
            'programado' => Mantenimiento::query()->where('estado', 'programado')->count(),
            'en_curso' => Mantenimiento::query()->where('estado', 'en_curso')->count(),
            'incidencias_abiertas' => Incidencia::query()->bloqueante()->count(),
            'activo' => $activo,
            'proximos' => $proximos,
        ];
    }

    private function formatearMonto(int $centimos): string
    {
        return number_format($centimos / 100, 2, '.', '');
    }
}