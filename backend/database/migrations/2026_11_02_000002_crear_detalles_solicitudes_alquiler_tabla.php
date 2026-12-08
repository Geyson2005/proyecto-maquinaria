<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para crear detalles solicitudes alquiler.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalles_solicitudes_alquiler', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('solicitud_alquiler_id')->constrained('solicitudes_alquiler')->restrictOnDelete();
            $table->foreignId('equipo_id')->nullable()->constrained('equipos')->restrictOnDelete();
            $table->foreignId('categoria_id')->nullable()->constrained('categorias_equipos')->restrictOnDelete();
            $table->unsignedSmallInteger('cantidad')->default(1);
            $table->timestamps();

            $table->index('solicitud_alquiler_id', 'detalles_solicitudes_alquiler_request_idx');
            $table->index('equipo_id', 'detalles_solicitudes_alquiler_equipos_idx');
            $table->index('categoria_id', 'detalles_solicitudes_alquiler_category_idx');
        });

        // Cada ítem pide un equipo concreto o una categoría con cantidad: exactamente una de las dos cosas.
        DB::statement('ALTER TABLE detalles_solicitudes_alquiler ADD CONSTRAINT detalles_solicitudes_alquiler_target_check CHECK (num_nonnulls(equipo_id, categoria_id) = 1)');
        DB::statement('ALTER TABLE detalles_solicitudes_alquiler ADD CONSTRAINT detalles_solicitudes_alquiler_quantity_check CHECK (cantidad >= 1)');
        DB::statement('ALTER TABLE detalles_solicitudes_alquiler ADD CONSTRAINT detalles_solicitudes_alquiler_equipos_quantity_check CHECK (equipo_id IS NULL OR cantidad = 1)');

        // No se repite el mismo equipo ni la misma categoría dentro de una solicitud.
        DB::statement('CREATE UNIQUE INDEX detalles_solicitudes_alquiler_equipos_unique ON detalles_solicitudes_alquiler (solicitud_alquiler_id, equipo_id) WHERE equipo_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX detalles_solicitudes_alquiler_category_unique ON detalles_solicitudes_alquiler (solicitud_alquiler_id, categoria_id) WHERE categoria_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('detalles_solicitudes_alquiler');
    }
};
