<?php

namespace App\Models;

use Database\Factories\CategoriaEquipoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Agrupa los equipos por categoría para facilitar su registro y búsqueda.
class CategoriaEquipo extends Model
{
    protected $table = 'categorias_equipos';

    use HasFactory;

    protected $fillable = [
        'nombre',
        'descripcion',
        'esta_activo',
    ];

    protected function casts(): array
    {
        return [
            'esta_activo' => 'boolean',
        ];
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creado_por');
    }

    public function actualizador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'actualizado_por');
    }

    public function equipos(): HasMany
    {
        return $this->hasMany(Equipo::class, 'categoria_id');
    }

    public function scopeActivo(Builder $consulta): Builder
    {
        return $consulta->where('esta_activo', true);
    }

    protected static function newFactory(): CategoriaEquipoFactory
    {
        return CategoriaEquipoFactory::new();
    }
}
