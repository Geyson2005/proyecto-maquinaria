<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\RolUsuario;
use Database\Factories\UsuarioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['nombre', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
// Representa la cuenta de acceso, su rol y el estado que habilita el uso del sistema.
class Usuario extends Authenticatable
{
    protected $table = 'users';

    use HasApiTokens, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'rol' => RolUsuario::class,
            'esta_activo' => 'boolean',
            'ultimo_acceso_en' => 'datetime',
        ];
    }

    public function tieneRol(RolUsuario ...$roles): bool
    {
        return $this->rol !== null && in_array($this->rol, $roles, true);
    }

    public function esAdministrador(): bool
    {
        return $this->tieneRol(RolUsuario::Administrador);
    }

    protected static function newFactory(): UsuarioFactory
    {
        return UsuarioFactory::new();
    }
}
