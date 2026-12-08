<?php

namespace App\Models;

use App\Enums\CondicionEquipo;
use App\Enums\ResultadoDevolucion;
use Database\Factories\DetalleDevolucionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

// Registra el resultado de la revisión de un equipo cuando se devuelve.
class DetalleDevolucion extends Model
{
    protected $table = 'detalles_devoluciones';

    use HasFactory;

    protected $fillable = [
        'condicion',
        'resultado',
        'accesorios',
        'elementos_faltantes',
        'descripcion_dano',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'condicion' => CondicionEquipo::class,
            'resultado' => ResultadoDevolucion::class,
        ];
    }

    public function devolucionAlquiler(): BelongsTo
    {
        return $this->belongsTo(DevolucionAlquiler::class, 'devolucion_alquiler_id');
    }

    public function detalleAlquiler(): BelongsTo
    {
        return $this->belongsTo(DetalleAlquiler::class, 'detalle_alquiler_id');
    }

    public function incidencia(): HasOne
    {
        return $this->hasOne(Incidencia::class, 'detalle_devolucion_id');
    }

    protected static function newFactory(): DetalleDevolucionFactory
    {
        return DetalleDevolucionFactory::new();
    }
}
