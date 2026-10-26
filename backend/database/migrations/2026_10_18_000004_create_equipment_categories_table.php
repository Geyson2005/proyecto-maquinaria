<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('is_active', 'equipment_categories_is_active_idx');
        });

        // Nombre único sin distinguir mayúsculas.
        DB::statement('CREATE UNIQUE INDEX equipment_categories_name_lower_unique ON equipment_categories (lower(name))');
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_categories');
    }
};
