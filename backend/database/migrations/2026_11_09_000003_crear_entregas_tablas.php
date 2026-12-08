<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para crear entregas.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entregas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('alquiler_id')->constrained('alquileres')->restrictOnDelete();
            $table->date('fecha_entrega');
            $table->foreignId('entregado_por')->constrained('users')->restrictOnDelete();
            $table->string('nombre_receptor', 150)->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->index('alquiler_id', 'entregas_rental_idx');
        });

        Schema::create('detalles_entregas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entrega_id')->constrained('entregas')->restrictOnDelete();
            $table->foreignId('detalle_alquiler_id')->constrained('detalles_alquileres')->restrictOnDelete();
            $table->string('condicion', 20);
            $table->text('accesorios')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            // Un equipo del alquiler solo se entrega una vez.
            $table->unique('detalle_alquiler_id', 'detalles_entregas_rental_item_unique');
            $table->index('entrega_id', 'detalles_entregas_delivery_idx');
        });

        DB::statement("ALTER TABLE detalles_entregas ADD CONSTRAINT detalles_entregas_condition_check CHECK (condicion IN ('bueno', 'regular', 'malo'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('detalles_entregas');
        Schema::dropIfExists('entregas');
    }
};
