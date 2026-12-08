<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para crear historiales estados equipos.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historiales_estados_equipos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('equipo_id')->constrained('equipos')->restrictOnDelete();
            $table->string('estado_anterior', 20)->nullable();
            $table->string('estado_nuevo', 20);
            $table->string('motivo', 500)->nullable();
            $table->foreignId('cambiado_por')->constrained('users')->restrictOnDelete();
            $table->string('tipo_contexto', 30)->nullable();
            $table->unsignedBigInteger('contexto_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['equipo_id', 'created_at'], 'historiales_estados_equipos_equipos_idx');
        });

        DB::statement(
            "ALTER TABLE historiales_estados_equipos ADD CONSTRAINT historiales_estados_equipos_to_status_check
            CHECK (estado_nuevo IN ('disponible', 'alquilado', 'mantenimiento', 'danado', 'inactivo'))"
        );

        DB::statement(
            "ALTER TABLE historiales_estados_equipos ADD CONSTRAINT historiales_estados_equipos_from_status_check
            CHECK (estado_anterior IS NULL OR estado_anterior IN ('disponible', 'alquilado', 'mantenimiento', 'danado', 'inactivo'))"
        );

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION historiales_estados_equipos_block_changes() RETURNS trigger AS $$
BEGIN
    RAISE EXCEPTION 'historiales_estados_equipos es de solo escritura: no se permite % sobre registros existentes', TG_OP;
END;
$$ LANGUAGE plpgsql;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER historiales_estados_equipos_no_update_delete
BEFORE UPDATE OR DELETE ON historiales_estados_equipos
FOR EACH ROW EXECUTE FUNCTION historiales_estados_equipos_block_changes();
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS historiales_estados_equipos_no_update_delete ON historiales_estados_equipos');
        Schema::dropIfExists('historiales_estados_equipos');
        DB::unprepared('DROP FUNCTION IF EXISTS historiales_estados_equipos_block_changes()');
    }
};
