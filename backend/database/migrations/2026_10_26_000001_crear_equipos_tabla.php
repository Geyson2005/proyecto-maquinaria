<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para crear equipos.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipos', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 30);
            $table->string('nombre', 150);
            $table->foreignId('categoria_id')->constrained('categorias_equipos')->restrictOnDelete();
            $table->string('marca', 100);
            $table->string('modelo', 100);
            $table->string('numero_serie', 100)->nullable();
            $table->text('descripcion')->nullable();
            $table->string('ubicacion', 150);
            $table->string('estado', 20)->default('disponible');
            $table->decimal('tarifa_diaria', 10, 2)->nullable();
            $table->foreignId('creado_por')->constrained('users')->restrictOnDelete();
            $table->foreignId('actualizado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('categoria_id', 'equipos_category_id_idx');
            $table->index('estado', 'equipos_status_idx');
        });

        DB::statement(
            "ALTER TABLE equipos ADD CONSTRAINT equipos_status_check
            CHECK (estado IN ('disponible', 'alquilado', 'mantenimiento', 'danado', 'inactivo'))"
        );

        DB::statement(
            'ALTER TABLE equipos ADD CONSTRAINT equipos_daily_rate_check
            CHECK (tarifa_diaria IS NULL OR tarifa_diaria >= 0)'
        );

        // Código y serie únicos sin distinguir mayúsculas. Varias series nulas están permitidas.
        DB::statement('CREATE UNIQUE INDEX equipos_code_lower_unique ON equipos (lower(codigo))');
        DB::statement('CREATE UNIQUE INDEX equipos_serial_number_lower_unique ON equipos (lower(numero_serie))');

        // Búsquedas con ILIKE '%texto%'.
        DB::statement('CREATE INDEX equipos_name_trgm_idx ON equipos USING gin (nombre gin_trgm_ops)');
        DB::statement('CREATE INDEX equipos_code_trgm_idx ON equipos USING gin (codigo gin_trgm_ops)');
        DB::statement('CREATE INDEX equipos_brand_trgm_idx ON equipos USING gin (marca gin_trgm_ops)');
        DB::statement('CREATE INDEX equipos_model_trgm_idx ON equipos USING gin (modelo gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('equipos');
    }
};
