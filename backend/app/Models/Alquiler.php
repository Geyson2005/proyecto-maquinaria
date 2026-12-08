<?php

namespace App\Models;

use App\Enums\EstadoAlquiler;
use Database\Factories\AlquilerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Relaciona el acuerdo de alquiler con el cliente, sus equipos, entregas y devoluciones.
class Alquiler extends Model
{
    protected $table = 'alquileres';

    use HasFactory;

    public const MONTO_MANUAL = 'manual';

    public const MONTO_CALCULADO = 'calculado';

    protected $fillable = [
        'cliente_id',
        'fecha_inicio',
        'fecha_devolucion_prevista',
        'monto_total',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_devolucion_prevista' => 'date',
            'estado' => EstadoAlquiler::class,
            'monto_total' => 'decimal:2',
            'completado_en' => 'datetime',
            'cancelado_en' => 'datetime',
            'atraso_notificado_en' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class, 'reserva_id');
    }

    public function solicitudAlquiler(): BelongsTo
    {
        return $this->belongsTo(SolicitudAlquiler::class, 'solicitud_alquiler_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleAlquiler::class, 'alquiler_id');
    }

    public function entregas(): HasMany
    {
        return $this->hasMany(Entrega::class, 'alquiler_id');
    }

    public function devoluciones(): HasMany
    {
        return $this->hasMany(DevolucionAlquiler::class, 'alquiler_id');
    }

    public function incidencias(): HasMany
    {
        return $this->hasMany(Incidencia::class, 'alquiler_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'alquiler_id');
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
        return $consulta->where('estado', EstadoAlquiler::Activo->value);
    }

    public function scopePendienteEntrega(Builder $consulta): Builder
    {
        return $consulta->where('estado', EstadoAlquiler::PendienteEntrega->value);
    }

    protected static function newFactory(): AlquilerFactory
    {
        return AlquilerFactory::new();
    }
}
