<?php

namespace App\Models;

use Database\Factories\AvailabilityBlockFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class AvailabilityBlock extends Model
{
    
    use HasFactory;

    protected $fillable = [
        'equipment_id',
        'start_date',
        'end_date',
        'reservation_item_id',
        'rental_item_id',
        'maintenance_id',
        'released_at',
        'released_reason',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'released_at' => 'datetime',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('released_at');
    }

    
    public function scopeOverlapping(Builder $query, string $start, ?string $end): Builder
    {
        return $query->whereRaw("period && daterange(?::date, ?::date, '[]')", [$start, $end]);
    }

    public function isReleased(): bool
    {
        return $this->released_at !== null;
    }
}