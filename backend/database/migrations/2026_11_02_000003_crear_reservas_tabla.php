<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para crear reservas.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservas', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 20);
            $table->foreignId('solicitud_alquiler_id')->nullable()->constrained('solicitudes_alquiler')->restrictOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->string('estado', 20)->default('activo');
            $table->timestamp('vence_en')->nullable();
            $table->timestamp('cancelado_en')->nullable();
            $table->foreignId('cancelado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('motivo_cancelacion', 500)->nullable();
            $table->foreignId('creado_por')->constrained('users')->restrictOnDelete();
            $table->foreignId('actualizado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique('codigo', 'reservas_code_unique');
            $table->index('estado', 'reservas_status_idx');
            $table->index('cliente_id', 'reservas_customer_idx');
            $table->index(['fecha_inicio', 'fecha_fin'], 'reservas_period_idx');
        });

        DB::statement("ALTER TABLE reservas ADD CONSTRAINT reservas_status_check CHECK (estado IN ('activo', 'cancelado', 'convertida', 'vencida'))");
        DB::statement('ALTER TABLE reservas ADD CONSTRAINT reservas_dates_check CHECK (fecha_fin >= fecha_inicio)');

        // Cancelar deja constancia de cuándo, quién y por qué.
        DB::statement("ALTER TABLE reservas ADD CONSTRAINT reservas_cancellation_check CHECK (estado <> 'cancelado' OR (cancelado_en IS NOT NULL AND cancelado_por IS NOT NULL AND motivo_cancelacion IS NOT NULL))");

        // Una solicitud solo puede tener una reserva vigente. Una cancelada o vencida no cuenta.
        DB::statement("CREATE UNIQUE INDEX reservas_request_active_unique ON reservas (solicitud_alquiler_id) WHERE solicitud_alquiler_id IS NOT NULL AND estado IN ('activo', 'convertida')");

        // Búsqueda de reservas por vencer (función opcional de vencimiento).
        DB::statement("CREATE INDEX reservas_expires_idx ON reservas (vence_en) WHERE estado = 'activo' AND vence_en IS NOT NULL");

        DB::statement('CREATE SEQUENCE IF NOT EXISTS secuencia_codigos_reservas START 1');
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas');
        DB::statement('DROP SEQUENCE IF EXISTS secuencia_codigos_reservas');
    }
};
