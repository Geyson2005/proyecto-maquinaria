<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

// Conserva la evidencia de cada operación y evita modificar o borrar el historial desde el modelo.
class RegistroAuditoria extends Model
{
    protected $table = 'registros_auditoria';

    public const UPDATED_AT = null;

    protected $fillable = [
        'usuario_id',
        'accion',
        'tipo_entidad',
        'entidad_id',
        'valores_anteriores',
        'valores_nuevos',
        'ip',
        'agente_usuario',
    ];

    protected function casts(): array
    {
        return [
            'valores_anteriores' => 'array',
            'valores_nuevos' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Los registros de auditoría no pueden modificarse.');
        });

        static::deleting(function (): never {
            throw new LogicException('Los registros de auditoría no pueden eliminarse.');
        });
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
