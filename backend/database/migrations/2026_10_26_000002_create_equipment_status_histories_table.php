<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->string('reason', 500)->nullable();
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->string('context_type', 30)->nullable();
            $table->unsignedBigInteger('context_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['equipment_id', 'created_at'], 'equipment_status_histories_equipment_idx');
        });

        DB::statement(
            "ALTER TABLE equipment_status_histories ADD CONSTRAINT equipment_status_histories_to_status_check
            CHECK (to_status IN ('available', 'rented', 'maintenance', 'damaged', 'inactive'))"
        );

        DB::statement(
            "ALTER TABLE equipment_status_histories ADD CONSTRAINT equipment_status_histories_from_status_check
            CHECK (from_status IS NULL OR from_status IN ('available', 'rented', 'maintenance', 'damaged', 'inactive'))"
        );

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION equipment_status_histories_block_changes() RETURNS trigger AS $$
BEGIN
    RAISE EXCEPTION 'equipment_status_histories es de solo escritura: no se permite % sobre registros existentes', TG_OP;
END;
$$ LANGUAGE plpgsql;
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER equipment_status_histories_no_update_delete
BEFORE UPDATE OR DELETE ON equipment_status_histories
FOR EACH ROW EXECUTE FUNCTION equipment_status_histories_block_changes();
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS equipment_status_histories_no_update_delete ON equipment_status_histories');
        Schema::dropIfExists('equipment_status_histories');
        DB::unprepared('DROP FUNCTION IF EXISTS equipment_status_histories_block_changes()');
    }
};
