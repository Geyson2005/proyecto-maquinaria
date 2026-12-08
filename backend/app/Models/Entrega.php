<?php

namespace App\Models;

use Database\Factories\EntregaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Agrupa los equipos entregados en una misma operación y los datos de recepción.
class Entrega extends Model
{
    protected $table = 'entregas';

    use HasFactory;

    protected $fillable = [
        'fecha_entrega',
        'nombre_receptor',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'fecha_entrega' => 'date',
        ];
    }

    public function alquiler(): BelongsTo
    {
        return $this->belongsTo(Alquiler::class, 'alquiler_id');
    }

    public function responsableEntrega(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'entregado_por');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleEntrega::class, 'entrega_id');
    }

    public function evidencias(): HasMany
    {
        return $this->hasMany(ArchivoEvidencia::class, 'entidad_id')->where('tipo_entidad', 'entrega');
    }

    protected static function newFactory(): EntregaFactory
    {
        return EntregaFactory::new();
    }
}
