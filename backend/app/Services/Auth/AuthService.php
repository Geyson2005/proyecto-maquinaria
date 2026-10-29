<?php

namespace App\Services\Auth;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function __construct(private readonly AuditService $audit) {}

    /**
     * Inicia sesión (sesión por cookie, Sanctum SPA). Requiere que la petición tenga sesión.
     */
    public function login(string $email, string $password, Request $request): User
    {
        $email = Str::lower(trim($email));
        $key = Str::transliterate($email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw BusinessRuleException::tooManyAttempts(RateLimiter::availableIn($key));
        }

        $user = User::query()->where('email', $email)->first();

        // Se verifica siempre una contraseña para igualar tiempos de respuesta.
        $passwordMatches = Hash::check($password, $user?->password ?? Hash::make(Str::random(32)));
        $isInternal = $user !== null && in_array($user->role, UserRole::internal(), true);

        if ($user === null || ! $passwordMatches || ! $isInternal) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            $this->audit->logEvent('auth.login_failed', 'user', $user?->id, [
                'email' => $email,
                'reason' => 'invalid_credentials',
            ]);

            throw ValidationException::withMessages([
                'email' => ['Credenciales incorrectas.'],
            ]);
        }

        if (! $user->is_active) {
            $this->audit->logEvent('auth.login_failed', 'user', $user->id, [
                'email' => $email,
                'reason' => 'account_disabled',
            ], $user);

            throw BusinessRuleException::accountDisabled();
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        RateLimiter::clear($key);

        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        $this->audit->log('auth.login', $user, null, null, $user);

        return $user;
    }

    public function logout(User $user, Request $request): void
    {
        $this->audit->log('auth.logout', $user, null, null, $user);

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }
}
