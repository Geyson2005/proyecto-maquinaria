<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para crear archivos equipos.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archivos_equipos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('equipo_id')->constrained('equipos')->restrictOnDelete();
            $table->string('clase', 20);
            $table->string('ruta', 500);
            $table->string('nombre_original', 255);
            $table->string('mime', 100);
            $table->unsignedInteger('tamano');
            $table->foreignId('subido_por')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('equipo_id', 'archivos_equipos_equipos_idx');
        });

        DB::statement("ALTER TABLE archivos_equipos ADD CONSTRAINT archivos_equipos_kind_check CHECK (clase IN ('foto', 'documento'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('archivos_equipos');
    }
};
