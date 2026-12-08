<?php

namespace App\Models;

use Database\Factories\DevolucionAlquilerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Agrupa los equipos recibidos en una devolución y conserva su fecha real.
class DevolucionAlquiler extends Model
{
    protected $table = 'devoluciones_alquiler';

    use HasFactory;

    protected $fillable = [
        'fecha_devolucion',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'fecha_devolucion' => 'date',
        ];
    }

    public function alquiler(): BelongsTo
    {
        return $this->belongsTo(Alquiler::class, 'alquiler_id');
    }

    public function responsableRegistro(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'registrado_por');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleDevolucion::class, 'devolucion_alquiler_id');
    }

    protected static function newFactory(): DevolucionAlquilerFactory
    {
        return DevolucionAlquilerFactory::new();
    }
}
