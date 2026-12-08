<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitudes_alquiler', function (Blueprint $tabla): void {
            // Las solicitudes anteriores pueden conservar su huella en blanco.
            $tabla->char('huella_solicitud', 64)->nullable();
        });

        // Solo se guardan huellas válidas: 64 caracteres hexadecimales en minúscula.
        DB::statement("ALTER TABLE solicitudes_alquiler ADD CONSTRAINT solicitudes_alquiler_huella_valida CHECK (huella_solicitud IS NULL OR huella_solicitud ~ '^[0-9a-f]{64}$')");

        // Permite buscar solicitudes con la misma huella dentro de un periodo.
        DB::statement('CREATE INDEX solicitudes_alquiler_huella_fecha_idx ON solicitudes_alquiler (huella_solicitud, created_at) WHERE huella_solicitud IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS solicitudes_alquiler_huella_fecha_idx');
        DB::statement('ALTER TABLE solicitudes_alquiler DROP CONSTRAINT IF EXISTS solicitudes_alquiler_huella_valida');

        Schema::table('solicitudes_alquiler', function (Blueprint $tabla): void {
            $tabla->dropColumn('huella_solicitud');
        });
    }
};
