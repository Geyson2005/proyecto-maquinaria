<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para crear devoluciones alquiler.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devoluciones_alquiler', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('alquiler_id')->constrained('alquileres')->restrictOnDelete();
            $table->date('fecha_devolucion');
            $table->foreignId('registrado_por')->constrained('users')->restrictOnDelete();
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->index('alquiler_id', 'devoluciones_alquiler_rental_idx');
        });

        Schema::create('detalles_devoluciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('devolucion_alquiler_id')->constrained('devoluciones_alquiler')->restrictOnDelete();
            $table->foreignId('detalle_alquiler_id')->constrained('detalles_alquileres')->restrictOnDelete();
            $table->string('condicion', 20);
            $table->string('resultado', 30);
            $table->text('accesorios')->nullable();
            $table->text('elementos_faltantes')->nullable();
            $table->text('descripcion_dano')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            // Un equipo del alquiler solo se devuelve una vez.
            $table->unique('detalle_alquiler_id', 'detalles_devoluciones_rental_item_unique');
            $table->index('devolucion_alquiler_id', 'detalles_devoluciones_return_idx');
        });

        DB::statement("ALTER TABLE detalles_devoluciones ADD CONSTRAINT detalles_devoluciones_condition_check CHECK (condicion IN ('bueno', 'regular', 'malo'))");
        DB::statement("ALTER TABLE detalles_devoluciones ADD CONSTRAINT detalles_devoluciones_outcome_check CHECK (resultado IN ('bueno', 'requiere_mantenimiento', 'danado'))");

        // Un daño o faltante exige su descripción; un equipo en buen estado no puede traer daños ni faltantes.
        DB::statement("ALTER TABLE detalles_devoluciones ADD CONSTRAINT detalles_devoluciones_damage_check CHECK (resultado <> 'danado' OR descripcion_dano IS NOT NULL OR elementos_faltantes IS NOT NULL)");
        DB::statement("ALTER TABLE detalles_devoluciones ADD CONSTRAINT detalles_devoluciones_good_check CHECK (resultado <> 'bueno' OR (descripcion_dano IS NULL AND elementos_faltantes IS NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('detalles_devoluciones');
        Schema::dropIfExists('devoluciones_alquiler');
    }
};
