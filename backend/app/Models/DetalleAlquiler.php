<?php

namespace App\Models;

use App\Enums\EstadoDetalleAlquiler;
use Database\Factories\DetalleAlquilerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

// Mantiene el estado individual de cada equipo incluido en el alquiler.
class DetalleAlquiler extends Model
{
    protected $table = 'detalles_alquileres';

    use HasFactory;

    protected $fillable = [
        'equipo_id',
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoDetalleAlquiler::class,
            'fecha_entrega' => 'date',
            'fecha_devolucion' => 'date',
        ];
    }

    public function alquiler(): BelongsTo
    {
        return $this->belongsTo(Alquiler::class, 'alquiler_id');
    }

    public function equipos(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'equipo_id');
    }

    public function detalleEntrega(): HasOne
    {
        return $this->hasOne(DetalleEntrega::class, 'detalle_alquiler_id');
    }

    public function detalleDevolucion(): HasOne
    {
        return $this->hasOne(DetalleDevolucion::class, 'detalle_alquiler_id');
    }

    public function bloqueoDisponibilidad(): HasOne
    {
        return $this->hasOne(BloqueoDisponibilidad::class, 'detalle_alquiler_id');
    }

    protected static function newFactory(): DetalleAlquilerFactory
    {
        return DetalleAlquilerFactory::new();
    }
}
