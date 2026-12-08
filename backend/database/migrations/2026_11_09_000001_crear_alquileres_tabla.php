<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Aplica el cambio de esquema para crear alquileres.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alquileres', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 20);
            $table->foreignId('reserva_id')->nullable()->constrained('reservas')->restrictOnDelete();
            $table->foreignId('solicitud_alquiler_id')->nullable()->constrained('solicitudes_alquiler')->restrictOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_devolucion_prevista');
            $table->string('estado', 20)->default('pendiente_entrega');
            $table->decimal('monto_total', 12, 2)->default(0);
            $table->string('origen_monto', 20)->default('manual');
            $table->timestamp('completado_en')->nullable();
            $table->timestamp('cancelado_en')->nullable();
            $table->foreignId('cancelado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('motivo_cancelacion', 500)->nullable();
            $table->timestamp('atraso_notificado_en')->nullable();
            $table->foreignId('creado_por')->constrained('users')->restrictOnDelete();
            $table->foreignId('actualizado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique('codigo', 'alquileres_code_unique');
            $table->index('estado', 'alquileres_status_idx');
            $table->index('cliente_id', 'alquileres_customer_idx');
            $table->index('fecha_devolucion_prevista', 'alquileres_return_date_idx');
            $table->index(['fecha_inicio', 'fecha_devolucion_prevista'], 'alquileres_period_idx');
        });

        DB::statement("ALTER TABLE alquileres ADD CONSTRAINT alquileres_status_check CHECK (estado IN ('pendiente_entrega', 'activo', 'finalizado', 'cancelado'))");
        DB::statement("ALTER TABLE alquileres ADD CONSTRAINT alquileres_amount_source_check CHECK (origen_monto IN ('manual', 'calculado'))");
        DB::statement('ALTER TABLE alquileres ADD CONSTRAINT alquileres_dates_check CHECK (fecha_devolucion_prevista >= fecha_inicio)');
        DB::statement('ALTER TABLE alquileres ADD CONSTRAINT alquileres_total_amount_check CHECK (monto_total >= 0)');

        // Cancelar deja constancia de cuándo, quién y por qué; finalizar deja la fecha de cierre.
        DB::statement("ALTER TABLE alquileres ADD CONSTRAINT alquileres_cancellation_check CHECK (estado <> 'cancelado' OR (cancelado_en IS NOT NULL AND cancelado_por IS NOT NULL AND motivo_cancelacion IS NOT NULL))");
        DB::statement("ALTER TABLE alquileres ADD CONSTRAINT alquileres_completion_check CHECK (estado <> 'finalizado' OR completado_en IS NOT NULL)");

        // Una reserva solo puede tener un alquiler vigente (uno cancelado no cuenta).
        DB::statement("CREATE UNIQUE INDEX alquileres_reservation_live_unique ON alquileres (reserva_id) WHERE reserva_id IS NOT NULL AND estado <> 'cancelado'");

        DB::statement('CREATE SEQUENCE IF NOT EXISTS secuencia_codigos_alquileres START 1');
    }

    public function down(): void
    {
        Schema::dropIfExists('alquileres');
        DB::statement('DROP SEQUENCE IF EXISTS secuencia_codigos_alquileres');
    }
};
