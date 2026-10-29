<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

// Violación de una regla de negocio. Se responde como JSON { message, code, ...contexto }.

class BusinessRuleException extends RuntimeException
{

    public function __construct(
        string $message,
        private readonly int $status = 422,
        private readonly string $errorCode = 'BUSINESS_RULE_VIOLATION',
        private readonly array $headers = [],
        private readonly array $context = [],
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

    public static function invalidStateTransition(string $from, string $to): self
    {
        return new self(
            "No se puede cambiar el estado del equipo de «{$from}» a «{$to}».",
            422,
            'INVALID_STATE_TRANSITION',
            [],
            ['from' => $from, 'to' => $to],
        );
    }

    
    public static function equipmentNotAvailable(array $conflicts): self
    {
        return new self(
            'El equipo no está disponible en el periodo indicado.',
            409,
            'EQUIPMENT_NOT_AVAILABLE',
            [],
            ['conflicts' => $conflicts],
        );
    }

    
    public static function equipmentHasCommitments(array $commitments): self
    {
        return new self(
            'El equipo tiene reservas o alquileres vigentes y no puede desactivarse.',
            409,
            'EQUIPMENT_HAS_COMMITMENTS',
            [],
            ['commitments' => $commitments],
        );
    }

    public function render(): JsonResponse
    {
        return response()->json(
            array_merge(['message' => $this->getMessage(), 'code' => $this->errorCode], $this->context),
            $this->status,
            $this->headers,
        );
    }

    // Es una respuesta esperada, no un fallo: se evita registrarla como error.
    
    public function report(): bool
    {
        return true;
    }
}