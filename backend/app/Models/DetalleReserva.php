<?php

namespace App\Models;

use Database\Factories\DetalleReservaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

// Vincula cada equipo apartado con su reserva.
class DetalleReserva extends Model
{
    protected $table = 'detalles_reservas';

    use HasFactory;

    protected $fillable = [
        'equipo_id',
    ];

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class, 'reserva_id');
    }

    public function equipos(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'equipo_id');
    }

    public function bloqueoDisponibilidad(): HasOne
    {
        return $this->hasOne(BloqueoDisponibilidad::class, 'detalle_reserva_id');
    }

    protected static function newFactory(): DetalleReservaFactory
    {
        return DetalleReservaFactory::new();
    }
}
