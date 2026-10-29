<?php

namespace Tests\Support;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * Sustituto de AuditService que siempre falla. Sirve para comprobar que los Services
 * revierten toda la operación cuando no se puede registrar la auditoría.
 */
class FailingAuditService extends AuditService
{
    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function log(string $action, Model $entity, ?array $old = null, ?array $new = null, ?User $actor = null): AuditLog
    {
        throw new RuntimeException('Fallo simulado de auditoría.');
    }
}
