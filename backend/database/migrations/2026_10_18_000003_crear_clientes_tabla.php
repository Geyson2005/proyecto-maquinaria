<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para crear clientes.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table): void {
            $table->id();
            $table->string('tipo_documento', 20);
            $table->string('numero_documento', 20);
            $table->string('nombre', 150);
            $table->string('nombre_contacto', 150)->nullable();
            $table->string('telefono', 30);
            $table->string('email', 150)->nullable();
            $table->string('direccion', 255)->nullable();
            $table->text('notas')->nullable();
            $table->boolean('esta_activo')->default(true);
            $table->foreignId('creado_por')->constrained('users')->restrictOnDelete();
            $table->foreignId('actualizado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['tipo_documento', 'numero_documento'], 'clientes_document_unique');
            $table->index('esta_activo', 'clientes_is_active_idx');
        });

        DB::statement(
            "ALTER TABLE clientes ADD CONSTRAINT clientes_document_type_check
            CHECK (tipo_documento IN ('dni', 'ruc', 'ce', 'pasaporte'))"
        );

        // Búsquedas con ILIKE '%texto%' sobre nombre y número de documento.
        DB::statement('CREATE INDEX clientes_name_trgm_idx ON clientes USING gin (nombre gin_trgm_ops)');
        DB::statement('CREATE INDEX clientes_document_number_trgm_idx ON clientes USING gin (numero_documento gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
