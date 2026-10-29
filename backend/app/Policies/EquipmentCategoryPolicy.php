<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\EquipmentCategory;
use App\Models\User;

class EquipmentCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isInternal($user);
    }

    public function view(User $user, EquipmentCategory $category): bool
    {
        return $this->isInternal($user);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, EquipmentCategory $category): bool
    {
        return $user->isAdmin();
    }

    public function changeStatus(User $user, EquipmentCategory $category): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, EquipmentCategory $category): bool
    {
        return $user->isAdmin();
    }

    private function isInternal(User $user): bool
    {
        return $user->hasRole(...UserRole::internal());
    }
}
