<?php

namespace App\Http\Resources;

use App\Enums\EstadoCobranza;
use App\Services\Rentals\ServicioSeguimientoAlquiler;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AlquilerRecurso extends JsonResource
{
    
    public function toArray(Request $solicitud): array
    {
        $seguimiento = app(ServicioSeguimientoAlquiler::class);
        $estado = $seguimiento->estadoPara($this->resource);

        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'reserva_id' => $this->reserva_id,
            'reserva' => $this->whenLoaded('reserva', fn () => $this->reserva === null ? null : [
                'id' => $this->reserva->id,
                'codigo' => $this->reserva->codigo,
            ]),
            'solicitud_alquiler_id' => $this->solicitud_alquiler_id,
            'solicitud_alquiler' => $this->whenLoaded('solicitudAlquiler', fn () => $this->solicitudAlquiler === null ? null : [
                'id' => $this->solicitudAlquiler->id,
                'codigo' => $this->solicitudAlquiler->codigo,
            ]),
            'cliente_id' => $this->cliente_id,
            'cliente' => $this->whenLoaded('cliente', fn () => [
                'id' => $this->cliente->id,
                'nombre' => $this->cliente->nombre,
                'tipo_documento' => $this->cliente->tipo_documento->value,
                'numero_documento' => $this->cliente->numero_documento,
            ]),
            'fecha_inicio' => $this->fecha_inicio?->toDateString(),
            'fecha_devolucion_prevista' => $this->fecha_devolucion_prevista?->toDateString(),
            'estado' => $this->estado->value,
            'etiqueta_estado' => $this->estado->etiqueta(),
            'estado_seguimiento' => $estado->value,
            'etiqueta_seguimiento' => $estado->etiqueta(),
            'dias_atraso' => $seguimiento->diasAtraso($this->resource),
            'monto_total' => $this->monto_total,
            'origen_monto' => $this->origen_monto,
            // El saldo solo se informa cuando la consulta cargó el total pagado (listado y ficha): evita consultas N+1.
            ...$this->saldo(),
            'completado_en' => $this->completado_en?->toIso8601String(),
            'cancelado_en' => $this->cancelado_en?->toIso8601String(),
            'cancelado_por' => $this->cancelado_por,
            'motivo_cancelacion' => $this->motivo_cancelacion,
            'detalles' => $this->whenLoaded('detalles', fn () => $this->detalles->map(fn ($detalle) => [
                'id' => $detalle->id,
                'equipo_id' => $detalle->equipo_id,
                'equipos' => $detalle->relationLoaded('equipos') && $detalle->equipos !== null ? [
                    'id' => $detalle->equipos->id,
                    'codigo' => $detalle->equipos->codigo,
                    'nombre' => $detalle->equipos->nombre,
                ] : null,
                'estado' => $detalle->estado->value,
                'etiqueta_estado' => $detalle->estado->etiqueta(),
                'fecha_entrega' => $detalle->fecha_entrega?->toDateString(),
                'fecha_devolucion' => $detalle->fecha_devolucion?->toDateString(),
            ])->values()),
            'entregas' => $this->whenLoaded('entregas', fn () => $this->entregas->map(fn ($entrega) => [
                'id' => $entrega->id,
                'fecha_entrega' => $entrega->fecha_entrega?->toDateString(),
                'nombre_receptor' => $entrega->nombre_receptor,
                'notas' => $entrega->notas,
                'responsable_entrega' => $entrega->relationLoaded('responsableEntrega') && $entrega->responsableEntrega !== null
                    ? ['id' => $entrega->responsableEntrega->id, 'nombre' => $entrega->responsableEntrega->nombre]
                    : null,
                'detalles' => $entrega->detalles->map(fn ($linea) => [
                    'equipos' => $linea->detalleAlquiler?->equipos === null ? null : [
                        'id' => $linea->detalleAlquiler->equipos->id,
                        'codigo' => $linea->detalleAlquiler->equipos->codigo,
                        'nombre' => $linea->detalleAlquiler->equipos->nombre,
                    ],
                    'condicion' => $linea->condicion->value,
                    'etiqueta_condicion' => $linea->condicion->etiqueta(),
                    'accesorios' => $linea->accesorios,
                    'observaciones' => $linea->observaciones,
                ])->values(),
            ])->values()),
            'devoluciones' => $this->whenLoaded('devoluciones', fn () => $this->devoluciones->map(fn ($devolucion) => [
                'id' => $devolucion->id,
                'fecha_devolucion' => $devolucion->fecha_devolucion?->toDateString(),
                'notas' => $devolucion->notas,
                'responsable_registro' => $devolucion->relationLoaded('responsableRegistro') && $devolucion->responsableRegistro !== null
                    ? ['id' => $devolucion->responsableRegistro->id, 'nombre' => $devolucion->responsableRegistro->nombre]
                    : null,
                'detalles' => $devolucion->detalles->map(fn ($linea) => [
                    'equipos' => $linea->detalleAlquiler?->equipos === null ? null : [
                        'id' => $linea->detalleAlquiler->equipos->id,
                        'codigo' => $linea->detalleAlquiler->equipos->codigo,
                        'nombre' => $linea->detalleAlquiler->equipos->nombre,
                    ],
                    'condicion' => $linea->condicion->value,
                    'etiqueta_condicion' => $linea->condicion->etiqueta(),
                    'resultado' => $linea->resultado->value,
                    'etiqueta_resultado' => $linea->resultado->etiqueta(),
                    'accesorios' => $linea->accesorios,
                    'elementos_faltantes' => $linea->elementos_faltantes,
                    'descripcion_dano' => $linea->descripcion_dano,
                    'observaciones' => $linea->observaciones,
                ])->values(),
            ])->values()),
            'incidencias' => $this->whenLoaded('incidencias', fn () => $this->incidencias->map(fn ($incidencia) => [
                'id' => $incidencia->id,
                'codigo' => $incidencia->codigo,
                'equipo_id' => $incidencia->equipo_id,
                'estado' => $incidencia->estado->value,
                'etiqueta_estado' => $incidencia->estado->etiqueta(),
            ])->values()),
            'pagos' => $this->whenLoaded('pagos', fn () => $this->pagos->map(fn ($pago) => [
                'id' => $pago->id,
                'codigo' => $pago->codigo,
                'monto' => $pago->monto,
                'metodo' => $pago->metodo->value,
                'etiqueta_metodo' => $pago->metodo->etiqueta(),
                'fecha_pago' => $pago->fecha_pago?->toDateString(),
                'referencia' => $pago->referencia,
                'estado' => $pago->estado->value,
                'etiqueta_estado' => $pago->estado->etiqueta(),
                'motivo_anulacion' => $pago->motivo_anulacion,
                'creador' => $pago->relationLoaded('creador') && $pago->creador !== null
                    ? ['id' => $pago->creador->id, 'nombre' => $pago->creador->nombre]
                    : null,
            ])->values()),
            'creado_por' => $this->creado_por,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    private function saldo(): array
    {
        $atributos = $this->resource->getAttributes();

        if (! array_key_exists('monto_pagado', $atributos)) {
            return [];
        }

        $total = (int) round(((float) $this->monto_total) * 100);
        $pagado = (int) round(((float) ($atributos['monto_pagado'] ?? 0)) * 100);
        $estado = EstadoCobranza::resolver($total, $pagado);

        return [
            'total_pagado' => number_format($pagado / 100, 2, '.', ''),
            'saldo' => number_format(EstadoCobranza::saldo($total, $pagado) / 100, 2, '.', ''),
            'estado_cobranza' => $estado->value,
            'etiqueta_cobranza' => $estado->etiqueta(),
        ];
    }
}