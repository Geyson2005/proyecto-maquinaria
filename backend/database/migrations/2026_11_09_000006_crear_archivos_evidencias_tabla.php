<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para crear archivos evidencias.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archivos_evidencias', function (Blueprint $table): void {
            $table->id();
            $table->string('tipo_entidad', 20);
            $table->unsignedBigInteger('entidad_id');
            $table->string('clase', 20)->default('foto');
            $table->string('ruta', 500);
            $table->string('nombre_original', 255);
            $table->string('mime', 100);
            $table->unsignedInteger('tamano');
            $table->foreignId('subido_por')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['tipo_entidad', 'entidad_id'], 'archivos_evidencias_entity_idx');
        });

        // El destino es polimórfico: la integridad del identificador la comprueba el servicio.
        DB::statement("ALTER TABLE archivos_evidencias ADD CONSTRAINT archivos_evidencias_entity_type_check CHECK (tipo_entidad IN ('entrega', 'incidencia'))");
        DB::statement("ALTER TABLE archivos_evidencias ADD CONSTRAINT archivos_evidencias_kind_check CHECK (clase IN ('foto'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('archivos_evidencias');
    }
};
