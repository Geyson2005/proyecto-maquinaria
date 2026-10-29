<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('availability_blocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();

            $table->unsignedBigInteger('reservation_item_id')->nullable();
            $table->unsignedBigInteger('rental_item_id')->nullable();
            $table->unsignedBigInteger('maintenance_id')->nullable();

            $table->timestamp('released_at')->nullable();
            $table->string('released_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['equipment_id', 'start_date'], 'availability_blocks_equipment_idx');
            $table->index('reservation_item_id', 'availability_blocks_reservation_item_idx');
            $table->index('rental_item_id', 'availability_blocks_rental_item_idx');
            $table->index('maintenance_id', 'availability_blocks_maintenance_idx');
        });

        DB::statement(
            "ALTER TABLE availability_blocks
            ADD COLUMN period daterange GENERATED ALWAYS AS (daterange(start_date, end_date, '[]')) STORED"
        );

        DB::statement(
            'ALTER TABLE availability_blocks ADD CONSTRAINT availability_blocks_dates_check
            CHECK (end_date IS NULL OR end_date >= start_date)'
        );

        DB::statement(
            'ALTER TABLE availability_blocks ADD CONSTRAINT availability_blocks_one_source_check
            CHECK (num_nonnulls(reservation_item_id, rental_item_id, maintenance_id) = 1)'
        );

        DB::statement(
            'ALTER TABLE availability_blocks ADD CONSTRAINT availability_blocks_no_overlap
            EXCLUDE USING gist (equipment_id WITH =, period WITH &&) WHERE (released_at IS NULL)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('availability_blocks');
    }
};
