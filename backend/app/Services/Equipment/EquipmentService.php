<?php

namespace App\Services\Equipment;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EquipmentService
{
    private const AUDITED = [
        'code', 'name', 'category_id', 'brand', 'model', 'serial_number',
        'description', 'location', 'daily_rate', 'status',
    ];

    // aqui recibe el servicio de auditoría y el de estados

    public function __construct(
        private readonly AuditService $audit,
        private readonly EquipmentStateService $states,
    ) {}



    
    public function create(array $data, User $actor): Equipment
    {
      // comprueba que exista categoria y este activa 
        $this->assertCategoryIsActive((int) $data['category_id']);

        try {
            return DB::transaction(function () use ($data, $actor): Equipment {
                $equipment = new Equipment;
                //normaliza los datos
                $equipment->fill($this->normalize($data));
                //asigna el estado inicial y el usuario que lo creo
                $equipment->forceFill([
                    'status' => EquipmentStatus::Available->value,
                    'created_by' => $actor->id,
                ])->save();

                $this->states->recordInitial($equipment, $actor);

                //se registra en auditoria
                $this->audit->log(
                    'equipment.created',
                    $equipment,
                    null,
                    $this->audit->snapshot($equipment, self::AUDITED),
                    $actor,
                );

                return $equipment;
            });
        } catch (UniqueConstraintViolationException $e) {
            throw $this->duplicate($e);
        }
    }

    /**
     * El estado nunca se modifica aquí: solo cambia por EquipmentStateService.
     */
    public function update(Equipment $equipment, array $data, User $actor): Equipment
    {
        //comprueba que exista categoria y este activa
        if (isset($data['category_id']) && (int) $data['category_id'] !== $equipment->category_id) {
            $this->assertCategoryIsActive((int) $data['category_id']);
        }

        try {
            //se actualiza el equipo
            return DB::transaction(function () use ($equipment, $data, $actor): Equipment {
                $equipment->fill($this->normalize($data));

                [$old, $new] = $this->audit->changes($equipment);

                if ($new !== []) {
                    $equipment->forceFill(['updated_by' => $actor->id])->save();
                    $this->audit->log('equipment.updated', $equipment, $old, $new, $actor);
                }

                return $equipment;
            });
        } catch (UniqueConstraintViolationException $e) {
            throw $this->duplicate($e);
        }
    }

    private function assertCategoryIsActive(int $categoryId): void
    {
        $category = EquipmentCategory::query()->find($categoryId);

        if ($category === null || ! $category->is_active) {
            throw ValidationException::withMessages([
                'category_id' => ['La categoría seleccionada no está activa.'],
            ]);
        }
    }

    
    private function normalize(array $data): array
    {
        if (isset($data['code']) && is_string($data['code'])) {
            $data['code'] = strtoupper(trim($data['code']));
        }

        foreach (['serial_number', 'description'] as $field) {
            if (array_key_exists($field, $data)) {
                $value = is_string($data[$field]) ? trim($data[$field]) : $data[$field];
                $data[$field] = $value === '' ? null : $value;
            }
        }

        return $data;
    }

    private function duplicate(UniqueConstraintViolationException $e): ValidationException
    {
        if (str_contains($e->getMessage(), 'equipment_serial_number_lower_unique')) {
            return ValidationException::withMessages([
                'serial_number' => ['Ya existe un equipo con ese número de serie.'],
            ]);
        }

        return ValidationException::withMessages([
            'code' => ['Ya existe un equipo con ese código.'],
        ]);
    }
}