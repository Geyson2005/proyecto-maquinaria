<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mantenimientos', function (Blueprint $tabla): void {
            $tabla->id();
            $tabla->string('codigo', 20);
            $tabla->foreignId('equipo_id')->constrained('equipos')->restrictOnDelete();
            $tabla->foreignId('incidencia_id')->nullable()->constrained('incidencias')->restrictOnDelete();
            $tabla->string('tipo', 20);
            $tabla->string('estado', 20)->default('programado');
            $tabla->date('fecha_inicio');
            $tabla->date('fecha_fin')->nullable();
            $tabla->text('descripcion');
            $tabla->text('notas')->nullable();
            $tabla->foreignId('tecnico_id')->nullable()->constrained('users')->restrictOnDelete();
            $tabla->timestamp('iniciado_en')->nullable();
            $tabla->timestamp('completado_en')->nullable();
            $tabla->text('notas_cierre')->nullable();
            $tabla->date('fecha_proximo_mantenimiento')->nullable();
            $tabla->timestamp('cancelado_en')->nullable();
            $tabla->foreignId('cancelado_por')->nullable()->constrained('users')->restrictOnDelete();
            $tabla->string('motivo_cancelacion', 500)->nullable();
            $tabla->foreignId('creado_por')->constrained('users')->restrictOnDelete();
            $tabla->foreignId('actualizado_por')->nullable()->constrained('users')->restrictOnDelete();
            $tabla->timestamps();

            $tabla->unique('codigo', 'mantenimientos_codigo_unico');
            $tabla->index('equipo_id', 'mantenimientos_equipo_indice');
            $tabla->index('estado', 'mantenimientos_estado_indice');
            $tabla->index('tipo', 'mantenimientos_tipo_indice');
            $tabla->index('tecnico_id', 'mantenimientos_tecnico_indice');
            $tabla->index(['fecha_inicio', 'fecha_fin'], 'mantenimientos_periodo_indice');
        });

        DB::statement("ALTER TABLE mantenimientos ADD CONSTRAINT mantenimientos_tipo_valido CHECK (tipo IN ('preventivo', 'correctivo'))");
        DB::statement("ALTER TABLE mantenimientos ADD CONSTRAINT mantenimientos_estado_valido CHECK (estado IN ('programado', 'en_curso', 'completado', 'cancelado'))");

        // Un periodo sin fecha de fin es válido («sin fecha de fin»); con fecha de fin, no puede ser anterior al inicio.
        DB::statement('ALTER TABLE mantenimientos ADD CONSTRAINT mantenimientos_fechas_validas CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio)');

        // Cada estado deja constancia de lo que lo define.
        DB::statement("ALTER TABLE mantenimientos ADD CONSTRAINT mantenimientos_inicio_valido CHECK (estado NOT IN ('en_curso', 'completado') OR iniciado_en IS NOT NULL)");
        DB::statement("ALTER TABLE mantenimientos ADD CONSTRAINT mantenimientos_cierre_valido CHECK (estado <> 'completado' OR completado_en IS NOT NULL)");
        DB::statement("ALTER TABLE mantenimientos ADD CONSTRAINT mantenimientos_cancelacion_valida CHECK (estado <> 'cancelado' OR (cancelado_en IS NOT NULL AND cancelado_por IS NOT NULL AND motivo_cancelacion IS NOT NULL))");

        // La próxima fecha programada solo aplica al mantenimiento preventivo y debe ser posterior al inicio.
        DB::statement("ALTER TABLE mantenimientos ADD CONSTRAINT mantenimientos_proxima_fecha_valida CHECK (fecha_proximo_mantenimiento IS NULL OR (tipo = 'preventivo' AND fecha_proximo_mantenimiento > fecha_inicio))");

        // Consulta rápida de los mantenimientos que mantienen al equipo bloqueado.
        DB::statement("CREATE INDEX mantenimientos_activos_indice ON mantenimientos (equipo_id) WHERE estado IN ('programado', 'en_curso')");

        // Próxima fecha programada de cada equipo (ficha y panel).
        DB::statement("CREATE INDEX mantenimientos_proxima_fecha_indice ON mantenimientos (fecha_proximo_mantenimiento) WHERE estado = 'completado' AND fecha_proximo_mantenimiento IS NOT NULL");

        DB::statement('CREATE SEQUENCE IF NOT EXISTS secuencia_codigos_mantenimientos START 1');
    }

    public function down(): void
    {
        Schema::dropIfExists('mantenimientos');
        DB::statement('DROP SEQUENCE IF EXISTS secuencia_codigos_mantenimientos');
    }
};
