<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $tabla): void {
            $tabla->id();
            $tabla->string('codigo', 20);
            $tabla->foreignId('alquiler_id')->constrained('alquileres')->restrictOnDelete();
            $tabla->decimal('monto', 12, 2);
            $tabla->string('metodo', 20);
            $tabla->date('fecha_pago');
            $tabla->string('referencia', 100)->nullable();
            $tabla->text('notas')->nullable();
            $tabla->string('estado', 20)->default('vigente');
            $tabla->timestamp('anulado_en')->nullable();
            $tabla->foreignId('anulado_por')->nullable()->constrained('users')->restrictOnDelete();
            $tabla->string('motivo_anulacion', 500)->nullable();
            $tabla->foreignId('creado_por')->constrained('users')->restrictOnDelete();
            $tabla->timestamps();

            $tabla->unique('codigo', 'pagos_codigo_unico');
            $tabla->index('alquiler_id', 'pagos_alquiler_indice');
            $tabla->index('estado', 'pagos_estado_indice');
            $tabla->index('fecha_pago', 'pagos_fecha_indice');
            $tabla->index('metodo', 'pagos_metodo_indice');
        });

        DB::statement('ALTER TABLE pagos ADD CONSTRAINT pagos_monto_positivo CHECK (monto > 0)');
        DB::statement("ALTER TABLE pagos ADD CONSTRAINT pagos_metodo_valido CHECK (metodo IN ('efectivo', 'transferencia', 'deposito', 'tarjeta', 'billetera_digital', 'otro'))");
        DB::statement("ALTER TABLE pagos ADD CONSTRAINT pagos_estado_valido CHECK (estado IN ('vigente', 'anulado'))");

        // La transferencia y el depósito exigen la referencia de la operación.
        DB::statement("ALTER TABLE pagos ADD CONSTRAINT pagos_referencia_requerida CHECK (metodo NOT IN ('transferencia', 'deposito') OR referencia IS NOT NULL)");

        // Anular deja constancia de cuándo, quién y por qué; un pago vigente no trae datos de anulación.
        DB::statement("ALTER TABLE pagos ADD CONSTRAINT pagos_anulacion_valida CHECK (estado <> 'anulado' OR (anulado_en IS NOT NULL AND anulado_por IS NOT NULL AND motivo_anulacion IS NOT NULL))");
        DB::statement("ALTER TABLE pagos ADD CONSTRAINT pagos_vigencia_valida CHECK (estado <> 'vigente' OR (anulado_en IS NULL AND anulado_por IS NULL AND motivo_anulacion IS NULL))");

        // La evidencia financiera no se borra ni se altera: un error se corrige anulando el pago.
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION proteger_pagos() RETURNS trigger AS $$
BEGIN
    IF TG_OP = 'DELETE' THEN
        RAISE EXCEPTION 'Los pagos no se eliminan: anule el pago indicando el motivo.';
    END IF;

    IF OLD.estado = 'anulado' THEN
        RAISE EXCEPTION 'Un pago anulado no se puede modificar.';
    END IF;

    IF NEW.codigo IS DISTINCT FROM OLD.codigo
        OR NEW.alquiler_id IS DISTINCT FROM OLD.alquiler_id
        OR NEW.monto IS DISTINCT FROM OLD.monto
        OR NEW.metodo IS DISTINCT FROM OLD.metodo
        OR NEW.fecha_pago IS DISTINCT FROM OLD.fecha_pago
        OR NEW.referencia IS DISTINCT FROM OLD.referencia
        OR NEW.creado_por IS DISTINCT FROM OLD.creado_por THEN
        RAISE EXCEPTION 'Los datos de un pago no se modifican: anule el pago y registre uno nuevo.';
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;
SQL);

        DB::unprepared('CREATE TRIGGER proteger_pagos_antes_de_modificar BEFORE UPDATE OR DELETE ON pagos FOR EACH ROW EXECUTE FUNCTION proteger_pagos()');

        DB::statement('CREATE SEQUENCE IF NOT EXISTS secuencia_codigos_pagos START 1');
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS proteger_pagos_antes_de_modificar ON pagos');
        Schema::dropIfExists('pagos');
        DB::unprepared('DROP FUNCTION IF EXISTS proteger_pagos()');
        DB::statement('DROP SEQUENCE IF EXISTS secuencia_codigos_pagos');
    }
};
