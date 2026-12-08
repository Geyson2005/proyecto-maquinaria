<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Mantenimiento;
use App\Models\Usuario;

class MantenimientoPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $this->interno($usuario);
    }

    public function view(Usuario $usuario, Mantenimiento $mantenimiento): bool
    {
        return $this->interno($usuario);
    }

    public function create(Usuario $usuario): bool
    {
        return $this->gestiona($usuario);
    }

    public function iniciar(Usuario $usuario, Mantenimiento $mantenimiento): bool
    {
        return $this->gestiona($usuario);
    }

    public function completar(Usuario $usuario, Mantenimiento $mantenimiento): bool
    {
        return $this->gestiona($usuario);
    }

    public function cancelar(Usuario $usuario, Mantenimiento $mantenimiento): bool
    {
        return $this->gestiona($usuario);
    }

    private function interno(Usuario $usuario): bool
    {
        return $usuario->tieneRol(RolUsuario::Administrador, RolUsuario::EncargadoAlquileres, RolUsuario::TecnicoMantenimiento);
    }

    private function gestiona(Usuario $usuario): bool
    {
        return $usuario->tieneRol(RolUsuario::Administrador, RolUsuario::TecnicoMantenimiento);
    }
}