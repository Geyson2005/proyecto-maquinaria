<?php

namespace App\Models;

use App\Enums\EstadoEquipo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

// Conserva cada cambio de estado del equipo con su motivo, fecha y responsable.
class HistorialEstadoEquipo extends Model
{
    protected $table = 'historiales_estados_equipos';

    public const UPDATED_AT = null;

    protected $fillable = [
        'equipo_id',
        'estado_anterior',
        'estado_nuevo',
        'motivo',
        'cambiado_por',
        'tipo_contexto',
        'contexto_id',
    ];

    protected function casts(): array
    {
        return [
            'estado_anterior' => EstadoEquipo::class,
            'estado_nuevo' => EstadoEquipo::class,
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('El historial de estados no puede modificarse.');
        });

        static::deleting(function (): never {
            throw new LogicException('El historial de estados no puede eliminarse.');
        });
    }

    public function equipos(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'equipo_id');
    }

    public function responsableCambio(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'cambiado_por');
    }
}
