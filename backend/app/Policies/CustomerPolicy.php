<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->allowed($user);
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->allowed($user);
    }

    public function changeStatus(User $user, Customer $customer): bool
    {
        return $this->allowed($user);
    }

    private function allowed(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::RentalManager);
    }
}
