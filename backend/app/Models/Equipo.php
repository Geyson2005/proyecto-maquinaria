<?php

namespace App\Models;

use App\Enums\EstadoEquipo;
use Database\Factories\EquipoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Representa la ficha del equipo y sus relaciones con la categoría, los archivos y el historial.
class Equipo extends Model
{
    use HasFactory;

    protected $table = 'equipos';

    protected $fillable = [
        'codigo',
        'nombre',
        'categoria_id',
        'marca',
        'modelo',
        'numero_serie',
        'descripcion',
        'ubicacion',
        'tarifa_diaria',
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoEquipo::class,
            'tarifa_diaria' => 'decimal:2',
        ];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaEquipo::class, 'categoria_id');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creado_por');
    }

    public function actualizador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'actualizado_por');
    }

    public function historialesEstado(): HasMany
    {
        return $this->hasMany(HistorialEstadoEquipo::class, 'equipo_id');
    }

    public function bloqueosDisponibilidad(): HasMany
    {
        return $this->hasMany(BloqueoDisponibilidad::class, 'equipo_id');
    }

    public function archivos(): HasMany
    {
        return $this->hasMany(ArchivoEquipo::class, 'equipo_id');
    }

    public function mantenimientos(): HasMany
    {
        return $this->hasMany(Mantenimiento::class, 'equipo_id');
    }

    protected static function newFactory(): EquipoFactory
    {
        return EquipoFactory::new();
    }
}
