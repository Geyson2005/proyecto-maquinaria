<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->string('kind', 20);
            $table->string('path', 500);
            $table->string('original_name', 255);
            $table->string('mime', 100);
            $table->unsignedInteger('size');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('equipment_id', 'equipment_files_equipment_idx');
        });

        DB::statement("ALTER TABLE equipment_files ADD CONSTRAINT equipment_files_kind_check CHECK (kind IN ('photo', 'document'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_files');
    }
};