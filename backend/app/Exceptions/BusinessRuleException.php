<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Violación de una regla de negocio. Se responde como JSON { message, code }.
 */
class BusinessRuleException extends RuntimeException
{
    
    public function __construct(
        string $message,
        private readonly int $status = 422,
        private readonly string $errorCode = 'BUSINESS_RULE_VIOLATION',
        private readonly array $headers = [],
    ) {
        parent::__construct($message);
    }

    public static function accountDisabled(): self
    {
        return new self('Cuenta desactivada. Contacte al administrador.', 403, 'ACCOUNT_DISABLED');
    }

    public static function tooManyAttempts(int $seconds): self
    {
        return new self(
            "Demasiados intentos fallidos. Intente nuevamente en {$seconds} segundos.",
            429,
            'TOO_MANY_ATTEMPTS',
            ['Retry-After' => (string) $seconds],
        );
    }

    public static function lastAdministrator(): self
    {
        return new self(
            'Debe existir al menos un administrador activo. La operación no está permitida.',
            422,
            'LAST_ADMINISTRATOR',
        );
    }

    public static function categoryInUse(): self
    {
        return new self(
            'La categoría tiene equipos asociados y no puede eliminarse. Desactívela en su lugar.',
            409,
            'CATEGORY_IN_USE',
        );
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode,
        ], $this->status, $this->headers);
    }

    /**
     * Es una respuesta esperada, no un fallo: se evita registrarla como error.
     */
    public function report(): bool
    {
        return true;
    }
}