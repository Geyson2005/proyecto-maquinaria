<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('seeding.admin.email');
        $password = config('seeding.admin.password');

        if (blank($email) || blank($password)) {
            throw new RuntimeException(
                'Define SEED_ADMIN_EMAIL y SEED_ADMIN_PASSWORD en backend/.env antes de ejecutar este seeder.'
            );
        }


        if (User::query()->where('email', $email)->exists()) {
            $this->command?->info("El administrador {$email} ya existe. No se modificó.");

            return;
        }

        $user = new User;
        $user->forceFill([
            'name' => config('seeding.admin.name'),
            'email' => $email,
            'password' => Hash::make($password),
            'role' => UserRole::Admin->value,
            'is_active' => true,
        ])->save();

        $this->command?->info("Administrador {$email} creado.");
    }
}
