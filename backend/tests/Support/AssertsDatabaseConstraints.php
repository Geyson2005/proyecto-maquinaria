<?php

namespace Tests\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;


trait AssertsDatabaseConstraints
{
    protected function insertUserRow(string $email = 'admin@example.test', string $role = 'admin'): int
    {
        return DB::table('users')->insertGetId([
            'name' => 'Usuario de prueba',
            'email' => $email,
            'password' => 'hash-de-prueba',
            'role' => $role,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }


    protected function customerRow(int $userId, array $override = []): array
    {
        return array_merge([
            'document_type' => 'dni',
            'document_number' => '12345678',
            'name' => 'Cliente de prueba',
            'phone' => '999111222',
            'is_active' => true,
            'created_by' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ], $override);
    }

    protected function categoryRow(int $userId, string $name = 'Excavadoras'): array
    {
        return [
            'name' => $name,
            'is_active' => true,
            'created_by' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }


    protected function assertRejectedByDatabase(callable $operation): void
    {
        try {
            DB::transaction($operation);
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('La base de datos debía rechazar la operación.');
    }

    
    protected function assertIndexesExist(array $expected): void
    {
        $existing = DB::table('pg_indexes')
            ->where('schemaname', 'public')
            ->pluck('indexname')
            ->all();

        foreach ($expected as $index) {
            $this->assertContains($index, $existing, "Falta el índice {$index}");
        }
    }
}