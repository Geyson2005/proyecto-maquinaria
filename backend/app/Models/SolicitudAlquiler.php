<?php

namespace App\Models;

use App\Enums\EstadoSolicitud;
use App\Enums\OrigenSolicitud;
use Database\Factories\SolicitudAlquilerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Conserva lo que pide el cliente antes de confirmar una reserva o un alquiler.
class SolicitudAlquiler extends Model
{
    protected $table = 'solicitudes_alquiler';

    use HasFactory;

    protected $fillable = [
        'cliente_id',
        'prospecto_nombre',
        'prospecto_documento',
        'prospecto_telefono',
        'prospecto_email',
        'inicio_solicitado',
        'fin_solicitado',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'inicio_solicitado' => 'date',
            'fin_solicitado' => 'date',
            'estado' => EstadoSolicitud::class,
            'origen' => OrigenSolicitud::class,
            'decidido_en' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleSolicitudAlquiler::class, 'solicitud_alquiler_id');
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'solicitud_alquiler_id');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creado_por');
    }

    public function actualizador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'actualizado_por');
    }

    public function responsableDecision(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'decidido_por');
    }

    public function scopePendiente(Builder $consulta): Builder
    {
        return $consulta->where('estado', EstadoSolicitud::Pendiente->value);
    }

    protected static function newFactory(): SolicitudAlquilerFactory
    {
        return SolicitudAlquilerFactory::new();
    }
}
