<?php

namespace App\Services\Asistente;

use App\Enums\PermisoAsistente;
use App\Enums\RolUsuario;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class ServicioTokenAsistente
{
    public function usuarioTecnico(): Usuario
    {
        $email = (string) config('asistente.correo_usuario');
        $usuario = Usuario::query()->where('email', $email)->first();

        if ($usuario === null) {
            $usuario = new Usuario;
            $usuario->forceFill([
                'nombre' => (string) config('asistente.nombre_usuario'),
                'email' => $email,
                // Clave aleatoria que nadie conoce: la cuenta solo entra con su token.
                'password' => Hash::make(Str::random(64)),
                'rol' => RolUsuario::Asistente->value,
                'esta_activo' => true,
            ])->save();

            return $usuario;
        }

        if ($usuario->rol !== RolUsuario::Asistente) {
            throw new RuntimeException("El usuario {$email} no tiene el rol Asistente y no puede usarse como cuenta del asistente.");
        }

        if (! $usuario->esta_activo) {
            throw new RuntimeException("La cuenta del asistente ({$email}) está desactivada. Actívela antes de emitir un token.");
        }

        return $usuario;
    }

    public function emitir(?int $dias = null): array
    {
        return DB::transaction(function () use ($dias): array {
            DB::selectOne('SELECT pg_advisory_xact_lock(3, hashtext(?))', [config('asistente.correo_usuario')]);
            $usuario = $this->usuarioTecnico();
            $nombre = (string) config('asistente.nombre_token');
            $usuario->tokens()->where('name', $nombre)->delete();

            $venceEn = now()->addDays(max(1, $dias ?? (int) config('asistente.dias_token')));
            $token = $usuario->createToken($nombre, PermisoAsistente::valores(), $venceEn);

            return ['usuario' => $usuario, 'token' => $token->plainTextToken, 'vence_en' => $venceEn];
        });
    }

    public function revocar(): int
    {
        $usuario = Usuario::query()->where('email', (string) config('asistente.correo_usuario'))->first();

        return $usuario === null ? 0 : $usuario->tokens()->where('name', (string) config('asistente.nombre_token'))->delete();
    }
}
