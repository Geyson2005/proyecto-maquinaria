<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para crear solicitudes alquiler.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_alquiler', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 20);
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->restrictOnDelete();
            $table->string('prospecto_nombre', 150)->nullable();
            $table->string('prospecto_documento', 30)->nullable();
            $table->string('prospecto_telefono', 30)->nullable();
            $table->string('prospecto_email', 150)->nullable();
            $table->date('inicio_solicitado');
            $table->date('fin_solicitado');
            $table->string('estado', 20)->default('pendiente');
            $table->string('origen', 20)->default('interno');
            $table->text('notas')->nullable();
            $table->string('motivo_decision', 500)->nullable();
            $table->foreignId('decidido_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('decidido_en')->nullable();
            $table->string('clave_idempotencia', 100)->nullable();
            $table->foreignId('creado_por')->constrained('users')->restrictOnDelete();
            $table->foreignId('actualizado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique('codigo', 'solicitudes_alquiler_code_unique');
            $table->index('estado', 'solicitudes_alquiler_status_idx');
            $table->index('cliente_id', 'solicitudes_alquiler_customer_idx');
            $table->index(['inicio_solicitado', 'fin_solicitado'], 'solicitudes_alquiler_period_idx');
        });

        DB::statement("ALTER TABLE solicitudes_alquiler ADD CONSTRAINT solicitudes_alquiler_status_check CHECK (estado IN ('pendiente', 'aprobada', 'rechazada', 'cancelado'))");
        DB::statement("ALTER TABLE solicitudes_alquiler ADD CONSTRAINT solicitudes_alquiler_source_check CHECK (origen IN ('interno', 'asistente'))");
        DB::statement('ALTER TABLE solicitudes_alquiler ADD CONSTRAINT solicitudes_alquiler_dates_check CHECK (fin_solicitado >= inicio_solicitado)');

        // Toda solicitud identifica a quien la pide: un cliente registrado o un prospecto (asistente).
        DB::statement('ALTER TABLE solicitudes_alquiler ADD CONSTRAINT solicitudes_alquiler_requester_check CHECK (cliente_id IS NOT NULL OR prospecto_nombre IS NOT NULL)');

        // Aprobar o rechazar deja constancia de quién y cuándo; rechazar exige el motivo.
        DB::statement("ALTER TABLE solicitudes_alquiler ADD CONSTRAINT solicitudes_alquiler_decision_check CHECK (estado NOT IN ('aprobada', 'rechazada') OR (decidido_por IS NOT NULL AND decidido_en IS NOT NULL))");
        DB::statement("ALTER TABLE solicitudes_alquiler ADD CONSTRAINT solicitudes_alquiler_rejection_reason_check CHECK (estado <> 'rechazada' OR motivo_decision IS NOT NULL)");

        DB::statement('CREATE UNIQUE INDEX solicitudes_alquiler_idempotency_key_unique ON solicitudes_alquiler (clave_idempotencia) WHERE clave_idempotencia IS NOT NULL');

        // Códigos REQ-000001 sin repeticiones aunque haya varias instancias de Laravel.
        DB::statement('CREATE SEQUENCE IF NOT EXISTS secuencia_codigos_solicitudes START 1');
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_alquiler');
        DB::statement('DROP SEQUENCE IF EXISTS secuencia_codigos_solicitudes');
    }
};
