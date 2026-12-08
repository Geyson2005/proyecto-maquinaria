<?php

namespace App\Models;

use App\Enums\EstadoMantenimiento;
use App\Enums\TipoMantenimiento;
use Database\Factories\MantenimientoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Mantenimiento extends Model
{
    use HasFactory;

    protected $table = 'mantenimientos';

    // Los servicios fijan el código, el estado, la incidencia y los datos de cierre y autoría.
    protected $fillable = [
        'equipo_id',
        'tipo',
        'fecha_inicio',
        'fecha_fin',
        'descripcion',
        'notas',
        'tecnico_id',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoMantenimiento::class,
            'estado' => EstadoMantenimiento::class,
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'fecha_proximo_mantenimiento' => 'date',
            'iniciado_en' => 'datetime',
            'completado_en' => 'datetime',
            'cancelado_en' => 'datetime',
        ];
    }

    public function equipos(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'equipo_id');
    }

    public function incidencia(): BelongsTo
    {
        return $this->belongsTo(Incidencia::class, 'incidencia_id');
    }

    // Responsable del mantenimiento.
    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'tecnico_id');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creado_por');
    }

    public function actualizador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'actualizado_por');
    }

    public function cancelador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'cancelado_por');
    }

    // Bloqueo de disponibilidad que mantiene el equipo en mantenimiento durante el periodo.
    public function bloqueoDisponibilidad(): HasOne
    {
        return $this->hasOne(BloqueoDisponibilidad::class, 'mantenimiento_id');
    }

    // Mantenimientos programados o en curso.
    public function scopeActivo(Builder $consulta): Builder
    {
        return $consulta->whereIn('estado', [EstadoMantenimiento::Programado->value, EstadoMantenimiento::EnCurso->value]);
    }

    protected static function newFactory(): MantenimientoFactory
    {
        return MantenimientoFactory::new();
    }
}
