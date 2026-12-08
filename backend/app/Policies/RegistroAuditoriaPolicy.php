<?php

namespace App\Policies;

use App\Models\Usuario;

// Comprueba los permisos del usuario para las operaciones del registro de auditoría.
class RegistroAuditoriaPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->esAdministrador();
    }
}
