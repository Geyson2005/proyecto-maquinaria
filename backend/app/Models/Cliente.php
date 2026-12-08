<?php

namespace App\Models;

use App\Enums\TipoDocumento;
use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Conserva la identificación y los datos de contacto de la persona o empresa que alquila.
class Cliente extends Model
{
    protected $table = 'clientes';

    use HasFactory;

    protected $fillable = [
        'tipo_documento',
        'numero_documento',
        'nombre',
        'nombre_contacto',
        'telefono',
        'email',
        'direccion',
        'notas',
        'esta_activo',
    ];

    protected function casts(): array
    {
        return [
            'tipo_documento' => TipoDocumento::class,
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

    public function scopeActivo(Builder $consulta): Builder
    {
        return $consulta->where('esta_activo', true);
    }

    protected static function newFactory(): ClienteFactory
    {
        return ClienteFactory::new();
    }
}
