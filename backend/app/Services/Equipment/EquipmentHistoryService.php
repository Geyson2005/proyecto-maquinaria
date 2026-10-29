<?php

namespace App\Services\Equipment;

use App\Enums\HistoryEventType;
use App\Models\Equipment;
use App\Models\EquipmentStatusHistory;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class EquipmentHistoryService
{
    /**
     * Movimientos del equipo, del más reciente al más antiguo. +
     */
    public function paginate(Equipment $equipment, array $filters, int $perPage): LengthAwarePaginator
    {
        $type = $filters['type'] ?? null;
        $timezone = config('maquinaria.timezone');
        $storage = config('app.timezone');

        $query = EquipmentStatusHistory::query()
            ->with('changer:id,name')
            ->where('equipment_id', $equipment->id);

        if ($type !== null && $type !== HistoryEventType::StatusChange->value) {
            $query->whereRaw('1 = 0');
        }

        if (! empty($filters['from'])) {
            $query->where('created_at', '>=', Carbon::parse($filters['from'], $timezone)->startOfDay()->setTimezone($storage));
        }

        if (! empty($filters['to'])) {
            $query->where('created_at', '<=', Carbon::parse($filters['to'], $timezone)->endOfDay()->setTimezone($storage));
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')->paginate($perPage);
    }
}