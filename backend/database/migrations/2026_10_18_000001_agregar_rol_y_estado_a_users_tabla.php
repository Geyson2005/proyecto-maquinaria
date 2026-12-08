<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para agregar rol y estado a users.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // El default solo sirve para filas existentes; se elimina abajo
            // para que todo usuario nuevo declare su rol explícitamente.
            $table->string('rol', 30)->default('encargado_alquileres')->after('password');
            $table->boolean('esta_activo')->default(true)->after('rol');
            $table->timestamp('ultimo_acceso_en')->nullable()->after('esta_activo');

            $table->index('rol', 'users_role_idx');
            $table->index('esta_activo', 'users_is_active_idx');
        });

        DB::statement(
            "ALTER TABLE users ADD CONSTRAINT users_role_check
            CHECK (rol IN ('administrador', 'encargado_alquileres', 'tecnico_mantenimiento', 'asistente'))"
        );

        DB::statement('ALTER TABLE users ALTER COLUMN rol DROP DEFAULT');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_role_idx');
            $table->dropIndex('users_is_active_idx');
            $table->dropColumn(['rol', 'esta_activo', 'ultimo_acceso_en']);
        });
    }
};
