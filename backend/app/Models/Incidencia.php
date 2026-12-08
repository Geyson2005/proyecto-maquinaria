<?php

namespace App\Models;

use App\Enums\EstadoIncidencia;
use App\Enums\GravedadIncidencia;
use App\Enums\TipoIncidencia;
use Database\Factories\IncidenciaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Relaciona el problema reportado con el equipo y su proceso de atención.
class Incidencia extends Model
{
    protected $table = 'incidencias';

    use HasFactory;

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_RETURN = 'devolucion';

    protected $fillable = [
        'equipo_id',
        'tipo',
        'gravedad',
        'descripcion',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoIncidencia::class,
            'gravedad' => GravedadIncidencia::class,
            'estado' => EstadoIncidencia::class,
            'revisado_en' => 'datetime',
            'resuelto_en' => 'datetime',
        ];
    }

    public function equipos(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'equipo_id');
    }

    public function alquiler(): BelongsTo
    {
        return $this->belongsTo(Alquiler::class, 'alquiler_id');
    }

    public function mantenimientos(): HasMany
    {
        return $this->hasMany(Mantenimiento::class, 'incidencia_id');
    }

    public function detalleDevolucion(): BelongsTo
    {
        return $this->belongsTo(DetalleDevolucion::class, 'detalle_devolucion_id');
    }

    public function reportador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'reportado_por');
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'revisado_por');
    }

    public function responsableResolucion(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'resuelto_por');
    }

    public function evidencias(): HasMany
    {
        return $this->hasMany(ArchivoEvidencia::class, 'entidad_id')->where('tipo_entidad', 'incidencia');
    }

    public function scopeBloqueante(Builder $consulta): Builder
    {
        return $consulta->whereIn('estado', [EstadoIncidencia::Abierta->value, EstadoIncidencia::EnRevision->value]);
    }

    protected static function newFactory(): IncidenciaFactory
    {
        return IncidenciaFactory::new();
    }
}
