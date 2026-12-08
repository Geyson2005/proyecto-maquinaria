<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Cliente;
use App\Models\Usuario;

// Comprueba los permisos del usuario para las operaciones del cliente.
class ClientePolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $this->permitido($usuario);
    }

    public function view(Usuario $usuario, Cliente $cliente): bool
    {
        return $this->permitido($usuario);
    }

    public function create(Usuario $usuario): bool
    {
        return $this->permitido($usuario);
    }

    public function update(Usuario $usuario, Cliente $cliente): bool
    {
        return $this->permitido($usuario);
    }

    public function cambiarEstado(Usuario $usuario, Cliente $cliente): bool
    {
        return $this->permitido($usuario);
    }

    private function permitido(Usuario $usuario): bool
    {
        return $usuario->tieneRol(RolUsuario::Administrador, RolUsuario::EncargadoAlquileres);
    }
}
