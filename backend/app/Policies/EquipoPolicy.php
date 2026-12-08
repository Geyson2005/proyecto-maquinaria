<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Equipo;
use App\Models\Usuario;

// Comprueba los permisos del usuario para las operaciones del equipo.
class EquipoPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $this->esInterno($usuario);
    }

    public function view(Usuario $usuario, Equipo $equipos): bool
    {
        return $this->esInterno($usuario);
    }

    public function create(Usuario $usuario): bool
    {
        return $usuario->esAdministrador();
    }

    public function update(Usuario $usuario, Equipo $equipos): bool
    {
        return $usuario->esAdministrador();
    }

    public function cambiarEstado(Usuario $usuario, Equipo $equipos): bool
    {
        return $usuario->esAdministrador();
    }

    public function verHistorial(Usuario $usuario, Equipo $equipos): bool
    {
        return $this->esInterno($usuario);
    }

    public function verDisponibilidad(Usuario $usuario, Equipo $equipos): bool
    {
        return $this->esInterno($usuario);
    }

    public function verArchivos(Usuario $usuario, Equipo $equipos): bool
    {
        return $this->esInterno($usuario);
    }

    public function subirArchivo(Usuario $usuario, Equipo $equipos): bool
    {
        return $usuario->esAdministrador();
    }

    private function esInterno(Usuario $usuario): bool
    {
        return $usuario->tieneRol(...RolUsuario::interno());
    }
}
