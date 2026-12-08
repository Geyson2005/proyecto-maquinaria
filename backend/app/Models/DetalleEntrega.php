<?php

namespace App\Models;

use App\Enums\CondicionEquipo;
use Database\Factories\DetalleEntregaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Registra la condición y los accesorios de un equipo al momento de entregarlo.
class DetalleEntrega extends Model
{
    protected $table = 'detalles_entregas';

    use HasFactory;

    protected $fillable = [
        'condicion',
        'accesorios',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'condicion' => CondicionEquipo::class,
        ];
    }

    public function entrega(): BelongsTo
    {
        return $this->belongsTo(Entrega::class, 'entrega_id');
    }

    public function detalleAlquiler(): BelongsTo
    {
        return $this->belongsTo(DetalleAlquiler::class, 'detalle_alquiler_id');
    }

    protected static function newFactory(): DetalleEntregaFactory
    {
        return DetalleEntregaFactory::new();
    }
}
