<?php

namespace App\Services\Availability;

use App\Enums\EquipmentStatus;
use App\Enums\UnavailabilityReason;
use App\Exceptions\BusinessRuleException;
use App\Models\AvailabilityBlock;
use App\Models\Equipment;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Reglas de disponibilidad por rango de fechas (periodos inclusivos por día).
 *
 * Un equipo NO está disponible en [inicio, fin] cuando:
 *  - está Inactivo (en cualquier periodo);
 *  - está en Mantenimiento o Dañado y el periodo termina hoy o después;
 *  - está Alquilado y el periodo incluye hoy;
 *  - tiene un bloqueo vigente (reserva, alquiler o mantenimiento) que se cruza con el periodo.
 *
*/

class AvailabilityService
{
    private const SOURCES = ['reservation_item_id', 'rental_item_id', 'maintenance_id'];

    
    public function today(): string
    {
        return Carbon::today(config('maquinaria.timezone'))->toDateString();
    }

    public function maxRangeDays(): int
    {
        return max(1, (int) config('maquinaria.availability_max_range_days'));
    }

    // Disponibilidad de todos los equipos que cumplan los filtros, paginada.
    
    public function query(string $start, string $end, array $filters, int $perPage): LengthAwarePaginator
    {
        $today = $this->today();
        $search = $filters['search'] ?? null;
        $availability = $filters['availability'] ?? 'all';

        $paginator = Equipment::query()
            ->with('category:id,name')
            ->when(! empty($filters['category_id']), fn ($q) => $q->where('category_id', (int) $filters['category_id']))
            ->when(! empty($filters['equipment_id']), fn ($q) => $q->whereKey((int) $filters['equipment_id']))
            ->when($search !== null, fn ($q) => $q->where(fn ($inner) => $inner
                ->where('name', 'ilike', $search)
                ->orWhere('code', 'ilike', $search)
                ->orWhere('brand', 'ilike', $search)
                ->orWhere('model', 'ilike', $search)))
            ->when($availability === 'unavailable', fn ($q) => $q->where(
                fn ($inner) => $this->applyUnavailable($inner, $start, $end, $today)
            ))
            ->when($availability === 'available', fn ($q) => $q->whereNot(
                fn ($inner) => $this->applyUnavailable($inner, $start, $end, $today)
            ))
            ->orderByRaw('lower(code)')
            ->orderBy('id')
            ->paginate($perPage);

        // Una sola consulta de bloqueos para toda la página (evita N+1).
        $blocks = $this->blocksFor($paginator->getCollection()->pluck('id')->all(), $start, $end)->groupBy('equipment_id');

        $paginator->setCollection(
            $paginator->getCollection()->map(
                fn (Equipment $equipment) => $this->result($equipment, $start, $end, $blocks->get($equipment->id, collect()))
            )
        );

        return $paginator;
    }

    // Disponibilidad de un solo equipo en el periodo.
    
    public function forEquipment(Equipment $equipment, string $start, ?string $end): array
    {
        return $this->result($equipment, $start, $end, $this->blocksFor([$equipment->id], $start, $end));
    }

    // Motivos por los que el equipo no está disponible (vacío si lo está). Nunca incluye datos de clientes.
    
    public function reasonsFor(Equipment $equipment, string $start, ?string $end, ?Collection $blocks = null): array
    {
        $blocks ??= $this->blocksFor([$equipment->id], $start, $end);

        $reasons = [];
        $blockCodes = [];

        foreach ($blocks as $block) {
            $reason = $this->blockReason($block);
            $blockCodes[] = $reason->value;
            $reasons[] = $this->payload($reason, $block->start_date->toDateString(), $block->end_date?->toDateString());
        }

        $statusReason = $this->statusReason($equipment->status, $start, $end, $this->today());

        if ($statusReason !== null && ! in_array($statusReason->value, $blockCodes, true)) {
            array_unshift($reasons, $this->payload($statusReason));
        }

        return $reasons;
    }

    
    // Crea un bloqueo de disponibilidad de forma segura ante concurrencia:
    // bloquea la fila del equipo, vuelve a comprobar y, si aun así PostgreSQL
    // detecta un cruce (SQLSTATE 23P01), responde con el mismo conflicto 409.
    
    public function createBlock(Equipment $equipment, string $start, ?string $end, string $sourceColumn, int $sourceId): AvailabilityBlock
    {
        if (! in_array($sourceColumn, self::SOURCES, true)) {
            throw new InvalidArgumentException("Origen de bloqueo desconocido: {$sourceColumn}");
        }

        if ($end !== null && $end < $start) {
            throw new InvalidArgumentException('La fecha final no puede ser anterior a la inicial.');
        }

        try {
            return DB::transaction(function () use ($equipment, $start, $end, $sourceColumn, $sourceId): AvailabilityBlock {
                $locked = Equipment::query()->whereKey($equipment->getKey())->lockForUpdate()->firstOrFail();

                $conflicts = $this->findConflicts($locked, $start, $end);

                if ($conflicts !== []) {
                    throw BusinessRuleException::equipmentNotAvailable($conflicts);
                }

                return AvailabilityBlock::create([
                    'equipment_id' => $locked->id,
                    'start_date' => $start,
                    'end_date' => $end,
                    $sourceColumn => $sourceId,
                ]);
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23P01') {
                throw BusinessRuleException::equipmentNotAvailable($this->reasonsFor($equipment, $start, $end));
            }

            throw $e;
        }
    }

    
    // Reservas y alquileres vigentes (no liberados y que no han terminado) del equipo.
    // Los mantenimientos no cuentan como compromisos que impidan desactivarlo.
    
    
    public function activeCommitments(Equipment $equipment): array
    {
        $today = $this->today();

        return AvailabilityBlock::query()
            ->active()
            ->where('equipment_id', $equipment->id)
            ->where(fn ($q) => $q->whereNotNull('reservation_item_id')->orWhereNotNull('rental_item_id'))
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $today))
            ->orderBy('start_date')
            ->get()
            ->map(function (AvailabilityBlock $block): array {
                $reason = $this->blockReason($block);

                return [
                    'block_id' => $block->id,
                    'type' => $reason === UnavailabilityReason::Reserved ? 'reservation' : 'rental',
                    'label' => $reason->label(),
                    'from' => $block->start_date->toDateString(),
                    'to' => $block->end_date?->toDateString(),
                ];
            })
            ->all();
    }

    //Estado «efectivo» de cada equipo: un equipo Disponible con una reserva activa que cubre hoy se presenta como «reserved» sin alterar su estado almacenado.
    
    
    public function effectiveStatuses(Collection $equipment): array
    {
        $availableIds = $equipment
            ->filter(fn (Equipment $item) => $item->status === EquipmentStatus::Available)
            ->pluck('id')
            ->all();

        $reserved = $availableIds === [] ? [] : AvailabilityBlock::query()
            ->active()
            ->whereIn('equipment_id', $availableIds)
            ->whereNotNull('reservation_item_id')
            ->whereRaw('period @> ?::date', [$this->today()])
            ->pluck('equipment_id')
            ->all();

        $map = [];

        foreach ($equipment as $item) {
            $map[$item->id] = in_array($item->id, $reserved, true) ? 'reserved' : $item->status->value;
        }

        return $map;
    }

    // Bloques del equipo que tocan el mes indicado (YYYY-MM), recortados a ese mes.

    public function calendar(Equipment $equipment, string $month): array
    {
        $first = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
        $monthStart = $first->toDateString();
        $monthEnd = $first->copy()->endOfMonth()->toDateString();

        $blocks = $this->blocksFor([$equipment->id], $monthStart, $monthEnd)
            ->map(function (AvailabilityBlock $block) use ($monthStart, $monthEnd): array {
                $reason = $this->blockReason($block);
                $start = $block->start_date->toDateString();
                $end = $block->end_date?->toDateString();

                return [
                    'type' => match ($reason) {
                        UnavailabilityReason::Reserved => 'reservation',
                        UnavailabilityReason::Rented => 'rental',
                        default => 'maintenance',
                    },
                    'label' => $reason->label(),
                    'start' => max($start, $monthStart),
                    'end' => $end === null ? $monthEnd : min($end, $monthEnd),
                    'open_ended' => $end === null,
                ];
            })
            ->values()
            ->all();

        return ['month' => $month, 'start' => $monthStart, 'end' => $monthEnd, 'blocks' => $blocks];
    }

    
    protected function findConflicts(Equipment $equipment, string $start, ?string $end): array
    {
        return $this->reasonsFor($equipment, $start, $end);
    }

    
    private function blocksFor(array $equipmentIds, string $start, ?string $end): Collection
    {
        if ($equipmentIds === []) {
            return collect();
        }

        return AvailabilityBlock::query()
            ->active()
            ->whereIn('equipment_id', $equipmentIds)
            ->overlapping($start, $end)
            ->orderBy('start_date')
            ->get();
    }

    
    private function result(Equipment $equipment, string $start, ?string $end, Collection $blocks): array
    {
        $reasons = $this->reasonsFor($equipment, $start, $end, $blocks);

        return [
            'equipment' => [
                'id' => $equipment->id,
                'code' => $equipment->code,
                'name' => $equipment->name,
                'category' => $equipment->category === null
                    ? null
                    : ['id' => $equipment->category->id, 'name' => $equipment->category->name],
                'status' => $equipment->status->value,
                'status_label' => $equipment->status->label(),
            ],
            'available' => $reasons === [],
            'reasons' => $reasons,
        ];
    }

    private function statusReason(EquipmentStatus $status, string $start, ?string $end, string $today): ?UnavailabilityReason
    {
        $endsTodayOrLater = $end === null || $end >= $today;

        return match ($status) {
            EquipmentStatus::Inactive => UnavailabilityReason::Inactive,
            EquipmentStatus::Maintenance => $endsTodayOrLater ? UnavailabilityReason::Maintenance : null,
            EquipmentStatus::Damaged => $endsTodayOrLater ? UnavailabilityReason::Damaged : null,
            EquipmentStatus::Rented => ($start <= $today && $endsTodayOrLater) ? UnavailabilityReason::Rented : null,
            EquipmentStatus::Available => null,
        };
    }

    private function blockReason(AvailabilityBlock $block): UnavailabilityReason
    {
        return match (true) {
            $block->reservation_item_id !== null => UnavailabilityReason::Reserved,
            $block->rental_item_id !== null => UnavailabilityReason::Rented,
            default => UnavailabilityReason::Maintenance,
        };
    }

    
    private function payload(UnavailabilityReason $reason, ?string $from = null, ?string $to = null): array
    {
        return ['code' => $reason->value, 'label' => $reason->label(), 'from' => $from, 'to' => $to];
    }

    // Condición SQL equivalente a «tiene al menos un motivo de no disponibilidad».
    
    private function applyUnavailable($query, string $start, string $end, string $today): void
    {
        $query->where('status', EquipmentStatus::Inactive->value);

        if ($end >= $today) {
            $query->orWhereIn('status', [EquipmentStatus::Maintenance->value, EquipmentStatus::Damaged->value]);
        }

        if ($start <= $today && $end >= $today) {
            $query->orWhere('status', EquipmentStatus::Rented->value);
        }

        $query->orWhereExists(function ($sub) use ($start, $end): void {
            $sub->selectRaw('1')
                ->from('availability_blocks')
                ->whereColumn('availability_blocks.equipment_id', 'equipment.id')
                ->whereNull('availability_blocks.released_at')
                ->whereRaw("availability_blocks.period && daterange(?::date, ?::date, '[]')", [$start, $end]);
        });
    }
}