<?php

namespace App\Services\Users;

use App\Enums\RolUsuario;
use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

// Gestiona las cuentas internas y aplica las restricciones al cambiar sus datos o su estado.
class ServicioUsuario
{
    public function __construct(private readonly ServicioAuditoria $auditoria) {}

    public function crear(array $datos, Usuario $actor): Usuario
    {
        return DB::transaction(function () use ($datos, $actor): Usuario {
            $usuario = new Usuario;
            $usuario->fill(Arr::only($datos, ['nombre', 'email', 'password']));
            $usuario->forceFill(['rol' => $datos['rol'], 'esta_activo' => true]);
            $usuario->save();

            $this->auditoria->registrar(
                'usuario.creado',
                $usuario,
                null,
                $this->auditoria->instantanea($usuario, ['nombre', 'email', 'rol', 'esta_activo']),
                $actor,
            );

            return $usuario;
        });
    }

    public function actualizar(Usuario $usuario, array $datos, Usuario $actor): Usuario
    {
        return DB::transaction(function () use ($usuario, $datos, $actor): Usuario {
            if ($usuario->rol === RolUsuario::Administrador && $datos['rol'] !== RolUsuario::Administrador->value) {
                $this->validarNoUltimoAdministradorActivo($usuario);
            }

            $usuario->fill(Arr::only($datos, ['nombre', 'email']));
            $usuario->forceFill(['rol' => $datos['rol']]);

            [$anterior, $nuevo] = $this->auditoria->cambios($usuario);

            if ($nuevo !== []) {
                $usuario->save();
                $this->auditoria->registrar('usuario.actualizado', $usuario, $anterior, $nuevo, $actor);
            }

            return $usuario;
        });
    }

    public function desactivar(Usuario $usuario, Usuario $actor): Usuario
    {
        return DB::transaction(function () use ($usuario, $actor): Usuario {
            if (! $usuario->esta_activo) {
                return $usuario;
            }

            $this->validarNoUltimoAdministradorActivo($usuario);

            $usuario->forceFill(['esta_activo' => false])->save();

            DB::table('sessions')->where('user_id', $usuario->id)->delete();
            $usuario->tokens()->delete();

            $this->auditoria->registrar('usuario.desactivado', $usuario, ['esta_activo' => true], ['esta_activo' => false], $actor);

            return $usuario;
        });
    }

    public function activar(Usuario $usuario, Usuario $actor): Usuario
    {
        return DB::transaction(function () use ($usuario, $actor): Usuario {
            if ($usuario->esta_activo) {
                return $usuario;
            }

            $usuario->forceFill(['esta_activo' => true])->save();

            $this->auditoria->registrar('usuario.activado', $usuario, ['esta_activo' => false], ['esta_activo' => true], $actor);

            return $usuario;
        });
    }

    private function validarNoUltimoAdministradorActivo(Usuario $usuario): void
    {
        if (! $usuario->esta_activo || $usuario->rol !== RolUsuario::Administrador) {
            return;
        }

        $administradoresActivos = Usuario::query()
            ->where('rol', RolUsuario::Administrador->value)
            ->where('esta_activo', true)
            ->lockForUpdate()
            ->pluck('id');

        if ($administradoresActivos->count() <= 1) {
            throw ExcepcionReglaNegocio::ultimoAdministrador();
        }
    }
}
