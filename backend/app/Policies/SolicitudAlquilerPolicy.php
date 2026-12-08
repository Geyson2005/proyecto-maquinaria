<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\SolicitudAlquiler;
use App\Models\Usuario;

// Comprueba los permisos del usuario para las operaciones de la solicitud de alquiler.
class SolicitudAlquilerPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $this->permitido($usuario);
    }

    public function view(Usuario $usuario, SolicitudAlquiler $solicitud): bool
    {
        return $this->permitido($usuario);
    }

    public function create(Usuario $usuario): bool
    {
        return $this->permitido($usuario);
    }

    public function update(Usuario $usuario, SolicitudAlquiler $solicitud): bool
    {
        return $this->permitido($usuario);
    }

    public function aprobar(Usuario $usuario, SolicitudAlquiler $solicitud): bool
    {
        return $this->permitido($usuario);
    }

    public function rechazar(Usuario $usuario, SolicitudAlquiler $solicitud): bool
    {
        return $this->permitido($usuario);
    }

    public function cancelar(Usuario $usuario, SolicitudAlquiler $solicitud): bool
    {
        return $this->permitido($usuario);
    }

    public function cotizar(Usuario $usuario, SolicitudAlquiler $solicitud): bool
    {
        return $this->permitido($usuario);
    }

    private function permitido(Usuario $usuario): bool
    {
        return $usuario->tieneRol(RolUsuario::Administrador, RolUsuario::EncargadoAlquileres);
    }
}
