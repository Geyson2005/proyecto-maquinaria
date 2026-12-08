<?php

namespace Database\Factories;

use App\Enums\RolUsuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// Genera datos de ejemplo de usuario y permite ajustar sus estados.
class UsuarioFactory extends Factory
{
    protected static ?string $contrasena;

    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$contrasena ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'rol' => RolUsuario::EncargadoAlquileres->value,
            'esta_activo' => true,
            'ultimo_acceso_en' => null,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function administrador(): static
    {
        return $this->state(fn (array $attributes) => [
            'rol' => RolUsuario::Administrador->value,
        ]);
    }

    public function encargadoAlquileres(): static
    {
        return $this->state(fn (array $attributes) => [
            'rol' => RolUsuario::EncargadoAlquileres->value,
        ]);
    }

    public function tecnico(): static
    {
        return $this->state(fn (array $attributes) => [
            'rol' => RolUsuario::TecnicoMantenimiento->value,
        ]);
    }

    public function asistente(): static
    {
        return $this->state(fn (array $attributes) => [
            'rol' => RolUsuario::Asistente->value,
        ]);
    }

    public function inactivo(): static
    {
        return $this->state(fn (array $attributes) => [
            'esta_activo' => false,
        ]);
    }
}
