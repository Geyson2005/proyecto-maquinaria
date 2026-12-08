<?php

namespace Tests\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

trait CompruebaRestriccionesBaseDatos
{
    protected function insertUserRow(string $correo = 'administrador@example.test', string $rol = 'administrador'): int
    {
        return DB::table('users')->insertGetId([
            'nombre' => 'Usuario de prueba',
            'email' => $correo,
            'password' => 'hash-de-prueba',
            'rol' => $rol,
            'esta_activo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function customerRow(int $usuarioId, array $cambios = []): array
    {
        return array_merge([
            'tipo_documento' => 'dni',
            'numero_documento' => '12345678',
            'nombre' => 'Cliente de prueba',
            'telefono' => '999111222',
            'esta_activo' => true,
            'creado_por' => $usuarioId,
            'created_at' => now(),
            'updated_at' => now(),
        ], $cambios);
    }

    protected function categoryRow(int $usuarioId, string $nombre = 'Excavadoras'): array
    {
        return [
            'nombre' => $nombre,
            'esta_activo' => true,
            'creado_por' => $usuarioId,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    protected function insertCategoryId(int $usuarioId, string $nombre = 'Excavadoras'): int
    {
        return DB::table('categorias_equipos')->insertGetId($this->categoryRow($usuarioId, $nombre));
    }

    protected function equipmentRow(int $usuarioId, int $categoriaId, array $cambios = []): array
    {
        return array_merge([
            'codigo' => 'EXC-001',
            'nombre' => 'Excavadora de prueba',
            'categoria_id' => $categoriaId,
            'marca' => 'Caterpillar',
            'modelo' => '320',
            'ubicacion' => 'Patio central',
            'creado_por' => $usuarioId,
            'created_at' => now(),
            'updated_at' => now(),
        ], $cambios);
    }

    protected function insertEquipmentId(array $cambios = []): int
    {
        $usuarioId = $this->insertUserRow('u'.uniqid().'@example.test');
        $categoriaId = $this->insertCategoryId($usuarioId, 'Categoría '.uniqid());
        $codigo = 'EQ-'.strtoupper(substr(uniqid(), -8));

        return DB::table('equipos')->insertGetId(
            $this->equipmentRow($usuarioId, $categoriaId, array_merge(['codigo' => $codigo], $cambios))
        );
    }

    protected function blockRow(int $equipoId, string $inicio, ?string $fin, array $cambios = []): array
    {
        return array_merge([
            'equipo_id' => $equipoId,
            'fecha_inicio' => $inicio,
            'fecha_fin' => $fin,
            'detalle_reserva_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ], $cambios);
    }

    protected function assertRejectedByDatabase(callable $operacion): void
    {
        try {
            DB::transaction($operacion);
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('La base de datos debía rechazar la operación.');
    }

    protected function assertRejectedWithSqlState(string $sqlEstado, callable $operacion): void
    {
        try {
            DB::transaction($operacion);
        } catch (QueryException $e) {
            $this->assertSame($sqlEstado, $e->errorInfo[0] ?? (string) $e->getCode());

            return;
        }

        $this->fail("La base de datos debía rechazar la operación con SQLSTATE {$sqlEstado}.");
    }

    protected function assertIndexesExist(array $prevista): void
    {
        $existente = DB::table('pg_indexes')
            ->where('schemaname', 'public')
            ->pluck('indexname')
            ->all();

        foreach ($prevista as $indice) {
            $this->assertContains($indice, $existente, "Falta el índice {$indice}");
        }
    }
}
