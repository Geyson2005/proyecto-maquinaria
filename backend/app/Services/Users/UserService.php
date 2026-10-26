<?php

namespace App\Services\Users;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UserService
{
    public function __construct(private readonly AuditService $audit) {}

  
    public function create(array $data, User $actor): User
    {
        return DB::transaction(function () use ($data, $actor): User {
            $user = new User;
            $user->fill(Arr::only($data, ['name', 'email', 'password']));
            $user->forceFill(['role' => $data['role'], 'is_active' => true]);
            $user->save();

            $this->audit->log(
                'user.created',
                $user,
                null,
                $this->audit->snapshot($user, ['name', 'email', 'role', 'is_active']),
                $actor,
            );

            return $user;
        });
    }

    
    public function update(User $user, array $data, User $actor): User
    {
        return DB::transaction(function () use ($user, $data, $actor): User {
            if ($user->role === UserRole::Admin && $data['role'] !== UserRole::Admin->value) {
                $this->assertNotLastActiveAdmin($user);
            }

            $user->fill(Arr::only($data, ['name', 'email']));
            $user->forceFill(['role' => $data['role']]);

            [$old, $new] = $this->audit->changes($user);

            if ($new !== []) {
                $user->save();
                $this->audit->log('user.updated', $user, $old, $new, $actor);
            }

            return $user;
        });
    }

    /**
     * Desactiva al usuario sin eliminarlo: conserva su historial e invalida sus sesiones y tokens.
     */
    public function deactivate(User $user, User $actor): User
    {
        return DB::transaction(function () use ($user, $actor): User {
            if (! $user->is_active) {
                return $user;
            }

            $this->assertNotLastActiveAdmin($user);

            $user->forceFill(['is_active' => false])->save();

            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->tokens()->delete();

            $this->audit->log('user.deactivated', $user, ['is_active' => true], ['is_active' => false], $actor);

            return $user;
        });
    }

    public function activate(User $user, User $actor): User
    {
        return DB::transaction(function () use ($user, $actor): User {
            if ($user->is_active) {
                return $user;
            }

            $user->forceFill(['is_active' => true])->save();

            $this->audit->log('user.activated', $user, ['is_active' => false], ['is_active' => true], $actor);

            return $user;
        });
    }

    /**
     * Impide dejar el sistema sin administradores activos.
     * Bloquea las filas de los administradores activos para evitar condiciones de carrera.
     */
    private function assertNotLastActiveAdmin(User $user): void
    {
        if (! $user->is_active || $user->role !== UserRole::Admin) {
            return;
        }

        $activeAdmins = User::query()
            ->where('role', UserRole::Admin->value)
            ->where('is_active', true)
            ->lockForUpdate()
            ->pluck('id');

        if ($activeAdmins->count() <= 1) {
            throw BusinessRuleException::lastAdministrator();
        }
    }
}