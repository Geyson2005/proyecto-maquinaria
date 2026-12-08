<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para crear bloqueos disponibilidad.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bloqueos_disponibilidad', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('equipo_id')->constrained('equipos')->restrictOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();

            $table->unsignedBigInteger('detalle_reserva_id')->nullable();
            $table->unsignedBigInteger('detalle_alquiler_id')->nullable();
            $table->unsignedBigInteger('mantenimiento_id')->nullable();

            $table->timestamp('liberado_en')->nullable();
            $table->string('motivo_liberacion', 255)->nullable();
            $table->timestamps();

            $table->index(['equipo_id', 'fecha_inicio'], 'bloqueos_disponibilidad_equipos_idx');
            $table->index('detalle_reserva_id', 'bloqueos_disponibilidad_reservation_item_idx');
            $table->index('detalle_alquiler_id', 'bloqueos_disponibilidad_rental_item_idx');
            $table->index('mantenimiento_id', 'bloqueos_disponibilidad_maintenance_idx');
        });

        DB::statement(
            "ALTER TABLE bloqueos_disponibilidad
            ADD COLUMN periodo daterange GENERATED ALWAYS AS (daterange(fecha_inicio, fecha_fin, '[]')) STORED"
        );

        DB::statement(
            'ALTER TABLE bloqueos_disponibilidad ADD CONSTRAINT bloqueos_disponibilidad_dates_check
            CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio)'
        );

        DB::statement(
            'ALTER TABLE bloqueos_disponibilidad ADD CONSTRAINT bloqueos_disponibilidad_one_source_check
            CHECK (num_nonnulls(detalle_reserva_id, detalle_alquiler_id, mantenimiento_id) = 1)'
        );

        DB::statement(
            'ALTER TABLE bloqueos_disponibilidad ADD CONSTRAINT bloqueos_disponibilidad_no_overlap
            EXCLUDE USING gist (equipo_id WITH =, periodo WITH &&) WHERE (liberado_en IS NULL)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('bloqueos_disponibilidad');
    }
};
