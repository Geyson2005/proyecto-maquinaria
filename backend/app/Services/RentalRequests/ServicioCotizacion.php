<?php

namespace App\Services\RentalRequests;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\SolicitudAlquiler;

// Calcula el importe estimado y prepara la cotización preliminar de una solicitud.
class ServicioCotizacion
{
    public function paraSolicitud(SolicitudAlquiler $solicitud): array
    {
        $dias = (int) $solicitud->inicio_solicitado->diffInDays($solicitud->fin_solicitado, true) + 1;

        $lineas = [];
        $pendiente = [];
        $totalCentimos = 0;

        $detalles = $solicitud->detalles()->with(['equipos:id,codigo,nombre,tarifa_diaria', 'categoria:id,nombre'])->orderBy('id')->get();

        foreach ($detalles as $detalle) {
            if ($detalle->equipo_id === null) {
                $pendiente[] = [
                    'nombre' => "Categoría {$detalle->categoria->nombre} (x{$detalle->cantidad})",
                    'motivo' => 'La categoría aún no tiene equipos asignados.',
                ];

                continue;
            }

            $equipos = $detalle->equipos;

            if ($equipos->tarifa_diaria === null) {
                $pendiente[] = [
                    'codigo' => $equipos->codigo,
                    'nombre' => $equipos->nombre,
                    'motivo' => 'El equipo no tiene tarifa diaria registrada.',
                ];

                continue;
            }

            $tarifaCentimos = (int) round(((float) $equipos->tarifa_diaria) * 100);
            $subtotal = $tarifaCentimos * $dias;
            $totalCentimos += $subtotal;

            $lineas[] = [
                'codigo' => $equipos->codigo,
                'nombre' => $equipos->nombre,
                'cantidad' => 1,
                'tarifa_diaria' => $this->formatearMonto($tarifaCentimos),
                'dias' => $dias,
                'subtotal' => $this->formatearMonto($subtotal),
            ];
        }

        return [
            'codigo_solicitud' => $solicitud->codigo,
            'inicio' => $solicitud->inicio_solicitado->toDateString(),
            'fin' => $solicitud->fin_solicitado->toDateString(),
            'dias' => $dias,
            'lineas' => $lineas,
            'no_calculable' => $pendiente,
            'total' => $this->formatearMonto($totalCentimos),
            'completa' => $pendiente === [],
        ];
    }

    public function documento(SolicitudAlquiler $solicitud): string
    {
        $cotizacion = $this->paraSolicitud($solicitud);

        if (! $cotizacion['completa']) {
            throw ExcepcionReglaNegocio::cotizacionIncompleta($cotizacion['no_calculable']);
        }

        $solicitud->loadMissing('cliente:id,nombre,tipo_documento,numero_documento');

        $clienteConsulta = e($solicitud->cliente?->nombre ?? $solicitud->prospecto_nombre ?? '—');
        $codigo = e($cotizacion['codigo_solicitud']);
        $periodo = e(date('d/m/Y', strtotime($cotizacion['inicio'])).' – '.date('d/m/Y', strtotime($cotizacion['fin'])));
        $dias = (int) $cotizacion['dias'];
        $total = e($cotizacion['total']);

        $filas = '';
        foreach ($cotizacion['lineas'] as $linea) {
            $filas .= '<tr><td>'.e($linea['codigo']).'</td><td>'.e($linea['nombre']).'</td>'
                .'<td class="num">'.e($linea['tarifa_diaria']).'</td>'
                .'<td class="num">'.e((string) $linea['dias']).'</td>'
                .'<td class="num">'.e($linea['subtotal']).'</td></tr>';
        }

        // Escapo los datos antes de insertarlos en el documento que se muestra al cliente.
        return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Cotización preliminar {$codigo}</title>
<style>
body { font-family: Arial, sans-serif; margin: 2rem; color: #1e293b; }
h1 { font-size: 1.25rem; margin-bottom: .25rem; }
table { width: 100%; border-collapse: collapse; margin-top: 1rem; font-size: .9rem; }
th, td { border: 1px solid #cbd5e1; padding: .4rem .6rem; text-align: left; }
.num { text-align: right; }
.total { font-weight: bold; }
.aviso { margin-top: 1.5rem; font-size: .8rem; color: #475569; }
@media print { body { margin: 1rem; } }
</style>
</head>
<body>
<h1>Cotización preliminar</h1>
<p>Solicitud: {$codigo}<br>Cliente: {$clienteConsulta}<br>Periodo: {$periodo} ({$dias} días)</p>
<table>
<thead><tr><th>Código</th><th>Equipo</th><th class="num">Tarifa diaria</th><th class="num">Días</th><th class="num">Subtotal</th></tr></thead>
<tbody>{$filas}</tbody>
<tfoot><tr class="total"><td colspan="4">Total estimado</td><td class="num">{$total}</td></tr></tfoot>
</table>
<p class="aviso">Cotización preliminar, sin valor tributario</p>
</body>
</html>
HTML;
    }

    private function formatearMonto(int $centimos): string
    {
        return number_format($centimos / 100, 2, '.', '');
    }
}
