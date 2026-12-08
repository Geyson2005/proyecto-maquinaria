<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\CategoriaEquipo;
use App\Models\Usuario;

// Comprueba los permisos del usuario para las operaciones de la categoría.
class CategoriaEquipoPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $this->esInterno($usuario);
    }

    public function view(Usuario $usuario, CategoriaEquipo $categoria): bool
    {
        return $this->esInterno($usuario);
    }

    public function create(Usuario $usuario): bool
    {
        return $usuario->esAdministrador();
    }

    public function update(Usuario $usuario, CategoriaEquipo $categoria): bool
    {
        return $usuario->esAdministrador();
    }

    public function cambiarEstado(Usuario $usuario, CategoriaEquipo $categoria): bool
    {
        return $usuario->esAdministrador();
    }

    public function delete(Usuario $usuario, CategoriaEquipo $categoria): bool
    {
        return $usuario->esAdministrador();
    }

    private function esInterno(Usuario $usuario): bool
    {
        return $usuario->tieneRol(...RolUsuario::interno());
    }
}
