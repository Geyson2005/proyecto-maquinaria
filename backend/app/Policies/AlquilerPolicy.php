<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Alquiler;
use App\Models\Usuario;

// Comprueba los permisos del usuario para las operaciones del alquiler.
class AlquilerPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $this->permitido($usuario);
    }

    public function view(Usuario $usuario, Alquiler $alquiler): bool
    {
        return $this->permitido($usuario);
    }

    public function create(Usuario $usuario): bool
    {
        return $this->permitido($usuario);
    }

    public function cancelar(Usuario $usuario, Alquiler $alquiler): bool
    {
        return $this->permitido($usuario);
    }

    public function entregar(Usuario $usuario, Alquiler $alquiler): bool
    {
        return $this->permitido($usuario);
    }

    public function registrarDevolucion(Usuario $usuario, Alquiler $alquiler): bool
    {
        return $this->permitido($usuario);
    }

    private function permitido(Usuario $usuario): bool
    {
        return $usuario->tieneRol(RolUsuario::Administrador, RolUsuario::EncargadoAlquileres);
    }
}
