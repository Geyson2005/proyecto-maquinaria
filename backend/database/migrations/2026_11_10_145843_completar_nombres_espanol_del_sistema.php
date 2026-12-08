<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Actualiza los nombres pendientes a español conservando los datos y la numeración de las operaciones.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('registros_auditoria', 'user_id')) {
            Schema::table('registros_auditoria', fn (Blueprint $tabla) => $tabla->renameColumn('user_id', 'usuario_id'));
        }
        if (Schema::hasColumn('registros_auditoria', 'user_agent')) {
            Schema::table('registros_auditoria', fn (Blueprint $tabla) => $tabla->renameColumn('user_agent', 'agente_usuario'));
        }
        if (Schema::hasColumn('bloqueos_disponibilidad', 'period')) {
            Schema::table('bloqueos_disponibilidad', fn (Blueprint $tabla) => $tabla->renameColumn('period', 'periodo'));
        }

        DB::statement('ALTER TABLE alquileres DROP CONSTRAINT IF EXISTS alquileres_amount_source_check');
        DB::table('alquileres')->where('origen_monto', 'calculated')->update(['origen_monto' => 'calculado']);
        DB::statement("ALTER TABLE alquileres ADD CONSTRAINT alquileres_amount_source_check CHECK (origen_monto IN ('manual', 'calculado'))");

        foreach ($this->secuencias() as $anterior => $actual) {
            if (DB::selectOne('SELECT to_regclass(?) AS nombre', [$anterior])->nombre !== null) {
                if (DB::selectOne('SELECT to_regclass(?) AS nombre', [$actual])->nombre === null) {
                    DB::statement("ALTER SEQUENCE {$anterior} RENAME TO {$actual}");
                } else {
                    $previa = DB::selectOne("SELECT last_value, is_called FROM {$anterior}");
                    $nueva = DB::selectOne("SELECT last_value, is_called FROM {$actual}");
                    $mayor = max($previa->last_value, $nueva->last_value);
                    $utilizada = ($previa->last_value === $mayor && $previa->is_called)
                        || ($nueva->last_value === $mayor && $nueva->is_called);
                    DB::select('SELECT setval(?::regclass, ?, ?::boolean)', [$actual, $mayor, $utilizada ? 'true' : 'false']);
                    DB::statement("DROP SEQUENCE {$anterior}");
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('registros_auditoria', function (Blueprint $tabla): void {
            $tabla->renameColumn('usuario_id', 'user_id');
            $tabla->renameColumn('agente_usuario', 'user_agent');
        });
        Schema::table('bloqueos_disponibilidad', fn (Blueprint $tabla) => $tabla->renameColumn('periodo', 'period'));
        DB::statement('ALTER TABLE alquileres DROP CONSTRAINT IF EXISTS alquileres_amount_source_check');
        DB::table('alquileres')->where('origen_monto', 'calculado')->update(['origen_monto' => 'calculated']);
        DB::statement("ALTER TABLE alquileres ADD CONSTRAINT alquileres_amount_source_check CHECK (origen_monto IN ('manual', 'calculated'))");
        foreach ($this->secuencias() as $anterior => $actual) {
            if (DB::selectOne('SELECT to_regclass(?) AS nombre', [$actual])->nombre !== null) {
                DB::statement("ALTER SEQUENCE {$actual} RENAME TO {$anterior}");
            }
        }
    }

    private function secuencias(): array
    {
        return [
            'rental_request_code_seq' => 'secuencia_codigos_solicitudes',
            'reservation_code_seq' => 'secuencia_codigos_reservas',
            'rental_code_seq' => 'secuencia_codigos_alquileres',
            'incident_code_seq' => 'secuencia_codigos_incidencias',
        ];
    }
};
