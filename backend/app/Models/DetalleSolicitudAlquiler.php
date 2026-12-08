<?php

namespace App\Models;

use Database\Factories\DetalleSolicitudAlquilerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Describe los equipos o las cantidades por categoría que se solicitan.
class DetalleSolicitudAlquiler extends Model
{
    protected $table = 'detalles_solicitudes_alquiler';

    use HasFactory;

    protected $fillable = [
        'equipo_id',
        'categoria_id',
        'cantidad',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
        ];
    }

    public function solicitudAlquiler(): BelongsTo
    {
        return $this->belongsTo(SolicitudAlquiler::class, 'solicitud_alquiler_id');
    }

    public function equipos(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'equipo_id');
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaEquipo::class, 'categoria_id');
    }

    protected static function newFactory(): DetalleSolicitudAlquilerFactory
    {
        return DetalleSolicitudAlquilerFactory::new();
    }
}
