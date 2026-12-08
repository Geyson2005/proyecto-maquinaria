<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Pago;
use App\Models\Usuario;

class PagoPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->tieneRol(RolUsuario::Administrador, RolUsuario::EncargadoAlquileres);
    }

    public function create(Usuario $usuario): bool
    {
        return $usuario->tieneRol(RolUsuario::Administrador, RolUsuario::EncargadoAlquileres);
    }

    public function anular(Usuario $usuario, Pago $pago): bool
    {
        return $usuario->tieneRol(RolUsuario::Administrador);
    }
}