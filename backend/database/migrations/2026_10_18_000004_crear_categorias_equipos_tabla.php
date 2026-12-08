<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para crear categorias equipos.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias_equipos', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 100);
            $table->text('descripcion')->nullable();
            $table->boolean('esta_activo')->default(true);
            $table->foreignId('creado_por')->constrained('users')->restrictOnDelete();
            $table->foreignId('actualizado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('esta_activo', 'categorias_equipos_is_active_idx');
        });

        // Nombre único sin distinguir mayúsculas.
        DB::statement('CREATE UNIQUE INDEX categorias_equipos_name_lower_unique ON categorias_equipos (lower(nombre))');
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias_equipos');
    }
};
