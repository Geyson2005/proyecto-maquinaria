<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para crear incidencias.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidencias', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 20);
            $table->foreignId('equipo_id')->constrained('equipos')->restrictOnDelete();
            $table->foreignId('alquiler_id')->nullable()->constrained('alquileres')->restrictOnDelete();
            $table->foreignId('detalle_devolucion_id')->nullable()->constrained('detalles_devoluciones')->restrictOnDelete();
            $table->string('tipo', 20);
            $table->string('gravedad', 20);
            $table->text('descripcion');
            $table->string('estado', 20)->default('abierta');
            $table->string('origen', 20)->default('manual');
            $table->foreignId('reportado_por')->constrained('users')->restrictOnDelete();
            $table->foreignId('revisado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('revisado_en')->nullable();
            $table->text('notas_resolucion')->nullable();
            $table->foreignId('resuelto_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('resuelto_en')->nullable();
            $table->timestamps();

            $table->unique('codigo', 'incidencias_code_unique');
            $table->index('equipo_id', 'incidencias_equipos_idx');
            $table->index('alquiler_id', 'incidencias_rental_idx');
            $table->index('estado', 'incidencias_status_idx');
        });

        DB::statement("ALTER TABLE incidencias ADD CONSTRAINT incidencias_type_check CHECK (tipo IN ('dano', 'pieza_faltante', 'falla_funcionamiento', 'otro'))");
        DB::statement("ALTER TABLE incidencias ADD CONSTRAINT incidencias_severity_check CHECK (gravedad IN ('baja', 'media', 'alta', 'critica'))");
        DB::statement("ALTER TABLE incidencias ADD CONSTRAINT incidencias_status_check CHECK (estado IN ('abierta', 'en_revision', 'resuelta'))");
        DB::statement("ALTER TABLE incidencias ADD CONSTRAINT incidencias_source_check CHECK (origen IN ('manual', 'devolucion'))");

        // Pasar a revisión o responsableResolucion deja constancia de quién y cuándo; responsableResolucion exige las notas.
        DB::statement("ALTER TABLE incidencias ADD CONSTRAINT incidencias_review_check CHECK (estado <> 'en_revision' OR (revisado_por IS NOT NULL AND revisado_en IS NOT NULL))");
        DB::statement("ALTER TABLE incidencias ADD CONSTRAINT incidencias_resolution_check CHECK (estado <> 'resuelta' OR (notas_resolucion IS NOT NULL AND resuelto_por IS NOT NULL AND resuelto_en IS NOT NULL))");

        // Una incidencia que nace de una devolución apunta al equipo devuelto; cada uno genera a lo sumo una.
        DB::statement("ALTER TABLE incidencias ADD CONSTRAINT incidencias_return_source_check CHECK (origen <> 'devolucion' OR detalle_devolucion_id IS NOT NULL)");
        DB::statement('CREATE UNIQUE INDEX incidencias_return_item_unique ON incidencias (detalle_devolucion_id) WHERE detalle_devolucion_id IS NOT NULL');

        // Consulta rápida de equipos con incidencias que bloquean su disponibilidad.
        DB::statement("CREATE INDEX incidencias_blocking_idx ON incidencias (equipo_id) WHERE estado IN ('abierta', 'en_revision')");

        DB::statement('CREATE SEQUENCE IF NOT EXISTS secuencia_codigos_incidencias START 1');
    }

    public function down(): void
    {
        Schema::dropIfExists('incidencias');
        DB::statement('DROP SEQUENCE IF EXISTS secuencia_codigos_incidencias');
    }
};
