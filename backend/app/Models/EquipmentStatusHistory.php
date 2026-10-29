<?php

namespace App\Models;

use App\Enums\EquipmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class EquipmentStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'equipment_id',
        'from_status',
        'to_status',
        'reason',
        'changed_by',
        'context_type',
        'context_id',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => EquipmentStatus::class,
            'to_status' => EquipmentStatus::class,
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('El historial de estados no puede modificarse.');
        });

        static::deleting(function (): never {
            throw new LogicException('El historial de estados no puede eliminarse.');
        });
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
