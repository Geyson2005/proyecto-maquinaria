<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para crear registros auditoria.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registros_auditoria', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('accion', 60);
            $table->string('tipo_entidad', 100);
            $table->unsignedBigInteger('entidad_id')->nullable();
            $table->jsonb('valores_anteriores')->nullable();
            $table->jsonb('valores_nuevos')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('agente_usuario', 512)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tipo_entidad', 'entidad_id'], 'registros_auditoria_entity_idx');
            $table->index('usuario_id', 'registros_auditoria_user_id_idx');
            $table->index('created_at', 'registros_auditoria_created_at_idx');
            $table->index('accion', 'registros_auditoria_action_idx');
        });

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION registros_auditoria_block_changes() RETURNS trigger AS $$
BEGIN
    RAISE EXCEPTION 'registros_auditoria es de solo escritura: no se permite % sobre registros existentes', TG_OP;
END;
$$ LANGUAGE plpgsql;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER registros_auditoria_no_update_delete
BEFORE UPDATE OR DELETE ON registros_auditoria
FOR EACH ROW EXECUTE FUNCTION registros_auditoria_block_changes();
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS registros_auditoria_no_update_delete ON registros_auditoria');
        Schema::dropIfExists('registros_auditoria');
        DB::unprepared('DROP FUNCTION IF EXISTS registros_auditoria_block_changes()');
    }
};
