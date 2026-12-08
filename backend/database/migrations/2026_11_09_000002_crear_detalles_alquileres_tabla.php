<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para crear detalles alquileres.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalles_alquileres', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('alquiler_id')->constrained('alquileres')->restrictOnDelete();
            $table->foreignId('equipo_id')->constrained('equipos')->restrictOnDelete();
            $table->string('estado', 20)->default('pendiente_entrega');
            $table->date('fecha_entrega')->nullable();
            $table->date('fecha_devolucion')->nullable();
            $table->timestamps();

            $table->unique(['alquiler_id', 'equipo_id'], 'detalles_alquileres_unique');
            $table->index('equipo_id', 'detalles_alquileres_equipos_idx');
            $table->index('estado', 'detalles_alquileres_status_idx');
        });

        DB::statement("ALTER TABLE detalles_alquileres ADD CONSTRAINT detalles_alquileres_status_check CHECK (estado IN ('pendiente_entrega', 'entregado', 'devuelto'))");

        // El estado del ítem debe ser coherente con sus fechas de entrega y devolución.
        DB::statement("ALTER TABLE detalles_alquileres ADD CONSTRAINT detalles_alquileres_pending_check CHECK (estado <> 'pendiente_entrega' OR (fecha_entrega IS NULL AND fecha_devolucion IS NULL))");
        DB::statement("ALTER TABLE detalles_alquileres ADD CONSTRAINT detalles_alquileres_delivered_check CHECK (estado <> 'entregado' OR fecha_entrega IS NOT NULL)");
        DB::statement("ALTER TABLE detalles_alquileres ADD CONSTRAINT detalles_alquileres_returned_check CHECK (estado <> 'devuelto' OR (fecha_entrega IS NOT NULL AND fecha_devolucion IS NOT NULL))");
        DB::statement('ALTER TABLE detalles_alquileres ADD CONSTRAINT detalles_alquileres_order_check CHECK (fecha_devolucion IS NULL OR fecha_entrega IS NULL OR fecha_devolucion >= fecha_entrega)');
    }

    public function down(): void
    {
        Schema::dropIfExists('detalles_alquileres');
    }
};
