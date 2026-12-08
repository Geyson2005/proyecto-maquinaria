<?php

namespace Database\Seeders;

use App\Enums\RolUsuario;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

// Crea el administrador inicial desde la configuración y conserva la cuenta si ya existe.
class AdministradorUsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $correo = config('semillas.admin.email');
        $contrasena = config('semillas.admin.password');

        if (blank($correo) || blank($contrasena)) {
            throw new RuntimeException(
                'Define SEED_ADMIN_EMAIL y SEED_ADMIN_PASSWORD en backend/.env antes de ejecutar este seeder.'
            );
        }

        if (Usuario::query()->where('email', $correo)->exists()) {
            $this->command?->info("El administrador {$correo} ya existe. No se modificó.");

            return;
        }

        $usuario = new Usuario;
        $usuario->forceFill([
            'nombre' => config('semillas.admin.nombre'),
            'email' => $correo,
            'password' => Hash::make($contrasena),
            'rol' => RolUsuario::Administrador->value,
            'esta_activo' => true,
        ])->save();

        $this->command?->info("Administrador {$correo} creado.");
    }
}
