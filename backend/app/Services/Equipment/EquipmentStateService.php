<?php

namespace App\Services\Equipment;

use App\Enums\EquipmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Equipment;
use App\Models\EquipmentStatusHistory;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Availability\AvailabilityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Único punto por el que cambia el estado de un equipo. Valida la matriz de
 * transiciones, el motivo y los compromisos vigentes, y deja constancia en el
 * historial y en la auditoría dentro de la misma transacción.
 */
class EquipmentStateService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly AvailabilityService $availability,
    ) {}

    public function recordInitial(Equipment $equipment, User $actor, string $reason = 'Registro inicial del equipo'): EquipmentStatusHistory
    {
        return EquipmentStatusHistory::create([
            'equipment_id' => $equipment->id,
            'from_status' => null,
            'to_status' => $equipment->status->value,
            'reason' => $reason,
            'changed_by' => $actor->id,
        ]);
    }

    
    public function transition(
        Equipment $equipment,
        EquipmentStatus $target,
        ?string $reason,
        User $actor,
        bool $manual = true,
        ?string $contextType = null,
        ?int $contextId = null,
    ): Equipment {
        //se obtiene el equipo bloqueado
        return DB::transaction(function () use ($equipment, $target, $reason, $actor, $manual, $contextType, $contextId): Equipment {
            $locked = Equipment::query()->whereKey($equipment->getKey())->lockForUpdate()->firstOrFail();
            $current = $locked->status;

            //comprueba que el equipo puede pasar a ese estado
            $allowed = $manual ? $current->canTransitionManuallyTo($target) : $current->canTransitionTo($target);

            if (! $allowed) {
                throw BusinessRuleException::invalidStateTransition($current->label(), $target->label());
            }

            //se limpia el motivo de entrada
            $reason = $reason === null ? null : trim($reason);
            $reason = $reason === '' ? null : $reason;

            //comprueba que si es manual y requiere motivo de entrada, se le da uno
            if ($manual && $target->requiresReasonOnEntry() && $reason === null) {
                throw ValidationException::withMessages([
                    'reason' => ['Debe indicar el motivo del cambio de estado.'],
                ]);
            }

            //comprueba que si es el estado inactivo, no hay compromisos vigentes

            if ($target === EquipmentStatus::Inactive) {
                $commitments = $this->availability->activeCommitments($locked);

                if ($commitments !== []) {
                    throw BusinessRuleException::equipmentHasCommitments($commitments);
                }
            }

            //se actualiza el estado y el usuario que lo cambio

            $locked->forceFill(['status' => $target->value, 'updated_by' => $actor->id])->save();

            //se registra en el historial 
            EquipmentStatusHistory::create([
                'equipment_id' => $locked->id,
                'from_status' => $current->value,
                'to_status' => $target->value,
                'reason' => $reason,
                'changed_by' => $actor->id,
                'context_type' => $contextType,
                'context_id' => $contextId,
            ]);

            //se registra en auditoria
            $this->audit->log(
                'equipment.status_changed',
                $locked,
                ['status' => $current->value],
                ['status' => $target->value, 'reason' => $reason],
                $actor,
            );

            return $locked;
        });
    }
}