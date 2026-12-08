<?php

namespace App\Models;

use Database\Factories\BloqueoDisponibilidadFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Representa el periodo que impide volver a asignar un equipo a otra operación.
class BloqueoDisponibilidad extends Model
{
    protected $table = 'bloqueos_disponibilidad';

    use HasFactory;

    protected $fillable = [
        'equipo_id',
        'fecha_inicio',
        'fecha_fin',
        'detalle_reserva_id',
        'detalle_alquiler_id',
        'mantenimiento_id',
        'liberado_en',
        'motivo_liberacion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'liberado_en' => 'datetime',
        ];
    }

    public function equipos(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'equipo_id');
    }

    public function detalleReserva(): BelongsTo
    {
        return $this->belongsTo(DetalleReserva::class, 'detalle_reserva_id');
    }

    public function detalleAlquiler(): BelongsTo
    {
        return $this->belongsTo(DetalleAlquiler::class, 'detalle_alquiler_id');
    }

    public function mantenimiento(): BelongsTo
    {
        return $this->belongsTo(Mantenimiento::class, 'mantenimiento_id');
    }

    public function scopeActivo(Builder $consulta): Builder
    {
        return $consulta->whereNull('liberado_en');
    }

    public function scopeSuperpuestos(Builder $consulta, string $inicio, ?string $fin): Builder
    {
        return $consulta->whereRaw("periodo && daterange(?::date, ?::date, '[]')", [$inicio, $fin]);
    }

    public function estaLiberado(): bool
    {
        return $this->liberado_en !== null;
    }

    protected static function newFactory(): BloqueoDisponibilidadFactory
    {
        return BloqueoDisponibilidadFactory::new();
    }
}
