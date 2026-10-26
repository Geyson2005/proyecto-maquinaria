<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditService
{
    
    private const SENSITIVE = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'token',
    ];

    
    public function log(string $action, Model $entity, ?array $old = null, ?array $new = null, ?User $actor = null): AuditLog
    {
        return $this->write(
            $action,
            Str::snake(class_basename($entity)),
            $entity->getKey(),
            $old,
            $new,
            $actor,
        );
    }

    
    public function logEvent(string $action, string $entityType, ?int $entityId = null, ?array $new = null, ?User $actor = null): AuditLog
    {
        return $this->write($action, $entityType, $entityId, null, $new, $actor);
    }

    
    public function snapshot(Model $model, array $keys): array
    {
        $values = [];

        foreach ($keys as $key) {
            $values[$key] = $this->normalize($model->getAttribute($key));
        }

        return $this->sanitize($values);
    }

    
    public function changes(Model $model): array
    {
        $dirty = $this->sanitize(Arr::except($model->getDirty(), ['updated_at']));

        $old = [];
        $new = [];

        foreach (array_keys($dirty) as $key) {
            $old[$key] = $this->normalize($model->getOriginal($key));
            $new[$key] = $this->normalize($model->getAttribute($key));
        }

        return [$old, $new];
    }

    
    private function write(string $action, string $entityType, mixed $entityId, ?array $old, ?array $new, ?User $actor): AuditLog
    {
        $actor ??= Auth::user();
        $request = request();
        $userAgent = $request->userAgent();

        return AuditLog::create([
            'user_id' => $actor?->getKey(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $old === null ? null : $this->sanitize($old),
            'new_values' => $new === null ? null : $this->sanitize($new),
            'ip' => $request->ip(),
            'user_agent' => $userAgent ? Str::limit($userAgent, 500, '') : null,
        ]);
    }

    
    private function sanitize(array $data): array
    {
        return Arr::except($data, self::SENSITIVE);
    }

    private function normalize(mixed $value): mixed
    {
        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d\TH:i:sP');
        }

        return $value;
    }
}