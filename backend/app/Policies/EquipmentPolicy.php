<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Equipment;
use App\Models\User;

class EquipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isInternal($user);
    }

    public function view(User $user, Equipment $equipment): bool
    {
        return $this->isInternal($user);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Equipment $equipment): bool
    {
        return $user->isAdmin();
    }

    public function changeStatus(User $user, Equipment $equipment): bool
    {
        return $user->isAdmin();
    }

    public function viewHistory(User $user, Equipment $equipment): bool
    {
        return $this->isInternal($user);
    }

    public function viewAvailability(User $user, Equipment $equipment): bool
    {
        return $this->isInternal($user);
    }

    public function viewFiles(User $user, Equipment $equipment): bool
    {
        return $this->isInternal($user);
    }

    public function uploadFile(User $user, Equipment $equipment): bool
    {
        return $user->isAdmin();
    }

    private function isInternal(User $user): bool
    {
        return $user->hasRole(...UserRole::internal());
    }
}