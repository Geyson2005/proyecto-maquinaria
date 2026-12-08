<?php

namespace App\Services\Auth;

use App\Enums\RolUsuario;
use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Comprueba el acceso de los usuarios internos y registra los intentos de inicio y cierre de sesión.
class ServicioAutenticacion
{
    private const MAXIMO_INTENTOS = 5;

    private const SEGUNDOS_ESPERA = 60;

    public function __construct(private readonly ServicioAuditoria $auditoria) {}

    public function iniciarSesion(string $correo, string $contrasena, Request $solicitud): Usuario
    {
        $correo = Str::lower(trim($correo));
        $clave = Str::transliterate($correo.'|'.$solicitud->ip());

        if (RateLimiter::tooManyAttempts($clave, self::MAXIMO_INTENTOS)) {
            throw ExcepcionReglaNegocio::demasiadosIntentos(RateLimiter::availableIn($clave));
        }

        $usuario = Usuario::query()->where('email', $correo)->first();

        // También compruebo un hash de respaldo cuando el correo no corresponde a un usuario.
        $contrasenaCoincide = Hash::check($contrasena, $usuario?->password ?? Hash::make(Str::random(32)));
        $esInterno = $usuario !== null && in_array($usuario->rol, RolUsuario::interno(), true);

        if ($usuario === null || ! $contrasenaCoincide || ! $esInterno) {
            RateLimiter::hit($clave, self::SEGUNDOS_ESPERA);

            $this->auditoria->registrarEvento('autenticacion.inicio_fallido', 'user', $usuario?->id, [
                'email' => $correo,
                'motivo' => 'credenciales_invalidas',
            ]);

            throw ValidationException::withMessages([
                'email' => ['Credenciales incorrectas.'],
            ]);
        }

        if (! $usuario->esta_activo) {
            $this->auditoria->registrarEvento('autenticacion.inicio_fallido', 'user', $usuario->id, [
                'email' => $correo,
                'motivo' => 'cuenta_desactivada',
            ], $usuario);

            throw ExcepcionReglaNegocio::cuentaDesactivada();
        }

        Auth::guard('web')->login($usuario);
        $solicitud->session()->regenerate();

        RateLimiter::clear($clave);

        $usuario->forceFill(['ultimo_acceso_en' => now()])->saveQuietly();

        $this->auditoria->registrar('autenticacion.sesion_iniciada', $usuario, null, null, $usuario);

        return $usuario;
    }

    public function cerrarSesion(Usuario $usuario, Request $solicitud): void
    {
        $this->auditoria->registrar('autenticacion.sesion_cerrada', $usuario, null, null, $usuario);

        Auth::guard('web')->logout();

        if ($solicitud->hasSession()) {
            $solicitud->session()->invalidate();
            $solicitud->session()->regenerateToken();
        }
    }
}
