<?php

namespace App\Models;

use App\Enums\EstadoReserva;
use Database\Factories\ReservaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Conserva el periodo durante el cual se apartan equipos para un cliente.
class Reserva extends Model
{
    protected $table = 'reservas';

    use HasFactory;

    protected $fillable = [
        'cliente_id',
        'fecha_inicio',
        'fecha_fin',
        'vence_en',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'estado' => EstadoReserva::class,
            'vence_en' => 'datetime',
            'cancelado_en' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function solicitudAlquiler(): BelongsTo
    {
        return $this->belongsTo(SolicitudAlquiler::class, 'solicitud_alquiler_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleReserva::class, 'reserva_id');
    }

    public function equipos(): BelongsToMany
    {
        return $this->belongsToMany(Equipo::class, 'detalles_reservas')->withTimestamps();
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

    public function scopeActivo(Builder $consulta): Builder
    {
        return $consulta->where('estado', EstadoReserva::Activo->value);
    }

    protected static function newFactory(): ReservaFactory
    {
        return ReservaFactory::new();
    }
}
