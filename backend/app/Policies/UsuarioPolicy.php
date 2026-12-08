<?php

namespace App\Policies;

use App\Models\Usuario;

// Comprueba los permisos del usuario para las operaciones del usuario.
class UsuarioPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->esAdministrador();
    }

    public function view(Usuario $usuario, Usuario $destino): bool
    {
        return $usuario->esAdministrador();
    }

    public function create(Usuario $usuario): bool
    {
        return $usuario->esAdministrador();
    }

    public function update(Usuario $usuario, Usuario $destino): bool
    {
        return $usuario->esAdministrador();
    }

    public function cambiarEstado(Usuario $usuario, Usuario $destino): bool
    {
        return $usuario->esAdministrador();
    }
}
