<?php

namespace App\Services\Categories;

use App\Exceptions\BusinessRuleException;
use App\Models\EquipmentCategory;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    private const AUDITED = ['name', 'description', 'is_active'];

    public function __construct(private readonly AuditService $audit) {}

    /**
     * @param  array{name: string, description?: string|null}  $data
     */
    public function create(array $data, User $actor): EquipmentCategory
    {
        try {
            return DB::transaction(function () use ($data, $actor): EquipmentCategory {
                $category = new EquipmentCategory;
                $category->fill($data);
                $category->forceFill(['is_active' => true, 'created_by' => $actor->id]);
                $category->save();

                $this->audit->log(
                    'category.created',
                    $category,
                    null,
                    $this->audit->snapshot($category, self::AUDITED),
                    $actor,
                );

                return $category;
            });
        } catch (UniqueConstraintViolationException) {
            throw $this->duplicateName();
        }
    }

    /**
     * @param  array{name: string, description?: string|null}  $data
     */
    public function update(EquipmentCategory $category, array $data, User $actor): EquipmentCategory
    {
        try {
            return DB::transaction(function () use ($category, $data, $actor): EquipmentCategory {
                $category->fill($data);

                [$old, $new] = $this->audit->changes($category);

                if ($new !== []) {
                    $category->forceFill(['updated_by' => $actor->id])->save();
                    $this->audit->log('category.updated', $category, $old, $new, $actor);
                }

                return $category;
            });
        } catch (UniqueConstraintViolationException) {
            throw $this->duplicateName();
        }
    }

    public function setActive(EquipmentCategory $category, bool $active, User $actor): EquipmentCategory
    {
        return DB::transaction(function () use ($category, $active, $actor): EquipmentCategory {
            if ($category->is_active === $active) {
                return $category;
            }

            $category->forceFill(['is_active' => $active, 'updated_by' => $actor->id])->save();

            $this->audit->log(
                $active ? 'category.activated' : 'category.deactivated',
                $category,
                ['is_active' => ! $active],
                ['is_active' => $active],
                $actor,
            );

            return $category;
        });
    }

    /**
     * Elimina la categoría solo si no está en uso. La llave foránea RESTRICT es la protección
     * definitiva: si hay equipos asociados (Sprint 2), PostgreSQL rechaza el borrado.
     */
    public function delete(EquipmentCategory $category, User $actor): void
    {
        try {
            DB::transaction(function () use ($category, $actor): void {
                $snapshot = $this->audit->snapshot($category, self::AUDITED);

                $category->delete();

                $this->audit->log('category.deleted', $category, $snapshot, null, $actor);
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? $e->getCode()) === '23503') {
                throw BusinessRuleException::categoryInUse();
            }

            throw $e;
        }
    }

    private function duplicateName(): ValidationException
    {
        return ValidationException::withMessages([
            'name' => ['Ya existe una categoría con ese nombre.'],
        ]);
    }
}
