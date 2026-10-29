<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30);
            $table->string('name', 150);
            $table->foreignId('category_id')->constrained('equipment_categories')->restrictOnDelete();
            $table->string('brand', 100);
            $table->string('model', 100);
            $table->string('serial_number', 100)->nullable();
            $table->text('description')->nullable();
            $table->string('location', 150);
            $table->string('status', 20)->default('available');
            $table->decimal('daily_rate', 10, 2)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('category_id', 'equipment_category_id_idx');
            $table->index('status', 'equipment_status_idx');
        });

        DB::statement(
            "ALTER TABLE equipment ADD CONSTRAINT equipment_status_check
            CHECK (status IN ('available', 'rented', 'maintenance', 'damaged', 'inactive'))"
        );

        DB::statement(
            'ALTER TABLE equipment ADD CONSTRAINT equipment_daily_rate_check
            CHECK (daily_rate IS NULL OR daily_rate >= 0)'
        );

        // Código y serie únicos sin distinguir mayúsculas. Varias series nulas están permitidas.
        DB::statement('CREATE UNIQUE INDEX equipment_code_lower_unique ON equipment (lower(code))');
        DB::statement('CREATE UNIQUE INDEX equipment_serial_number_lower_unique ON equipment (lower(serial_number))');

        // Búsquedas con ILIKE '%texto%'.
        DB::statement('CREATE INDEX equipment_name_trgm_idx ON equipment USING gin (name gin_trgm_ops)');
        DB::statement('CREATE INDEX equipment_code_trgm_idx ON equipment USING gin (code gin_trgm_ops)');
        DB::statement('CREATE INDEX equipment_brand_trgm_idx ON equipment USING gin (brand gin_trgm_ops)');
        DB::statement('CREATE INDEX equipment_model_trgm_idx ON equipment USING gin (model gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};
