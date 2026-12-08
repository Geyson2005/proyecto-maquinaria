<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Incidencia;
use App\Models\Usuario;

// Comprueba los permisos del usuario para las operaciones de la incidencia.
class IncidenciaPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $this->interno($usuario);
    }

    public function view(Usuario $usuario, Incidencia $incidencia): bool
    {
        return $this->interno($usuario);
    }

    public function create(Usuario $usuario): bool
    {
        return $this->interno($usuario);
    }

    public function revisar(Usuario $usuario, Incidencia $incidencia): bool
    {
        return $this->puedeGestionar($usuario);
    }

    public function resolver(Usuario $usuario, Incidencia $incidencia): bool
    {
        return $this->puedeGestionar($usuario);
    }

    private function interno(Usuario $usuario): bool
    {
        return $usuario->tieneRol(RolUsuario::Administrador, RolUsuario::EncargadoAlquileres, RolUsuario::TecnicoMantenimiento);
    }

    private function puedeGestionar(Usuario $usuario): bool
    {
        return $usuario->tieneRol(RolUsuario::Administrador, RolUsuario::TecnicoMantenimiento);
    }
}
