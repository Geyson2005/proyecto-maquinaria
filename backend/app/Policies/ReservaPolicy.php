<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Reserva;
use App\Models\Usuario;

// Comprueba los permisos del usuario para las operaciones de la reserva.
class ReservaPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $this->permitido($usuario);
    }

    public function view(Usuario $usuario, Reserva $reserva): bool
    {
        return $this->permitido($usuario);
    }

    public function create(Usuario $usuario): bool
    {
        return $this->permitido($usuario);
    }

    public function cancelar(Usuario $usuario, Reserva $reserva): bool
    {
        return $this->permitido($usuario);
    }

    public function verCancelaciones(Usuario $usuario): bool
    {
        return $this->permitido($usuario);
    }

    private function permitido(Usuario $usuario): bool
    {
        return $usuario->tieneRol(RolUsuario::Administrador, RolUsuario::EncargadoAlquileres);
    }
}
