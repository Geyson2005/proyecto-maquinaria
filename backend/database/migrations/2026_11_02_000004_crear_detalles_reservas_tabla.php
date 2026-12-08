<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para crear detalles reservas.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalles_reservas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reserva_id')->constrained('reservas')->restrictOnDelete();
            $table->foreignId('equipo_id')->constrained('equipos')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['reserva_id', 'equipo_id'], 'detalles_reservas_unique');
            $table->index('equipo_id', 'detalles_reservas_equipos_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalles_reservas');
    }
};
