<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('document_type', 20);
            $table->string('document_number', 20);
            $table->string('name', 150);
            $table->string('contact_name', 150)->nullable();
            $table->string('phone', 30);
            $table->string('email', 150)->nullable();
            $table->string('address', 255)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['document_type', 'document_number'], 'customers_document_unique');
            $table->index('is_active', 'customers_is_active_idx');
        });

        DB::statement(
            "ALTER TABLE customers ADD CONSTRAINT customers_document_type_check
            CHECK (document_type IN ('dni', 'ruc', 'ce', 'passport'))"
        );

        // Búsquedas con ILIKE '%texto%' sobre nombre y número de documento.
        DB::statement('CREATE INDEX customers_name_trgm_idx ON customers USING gin (name gin_trgm_ops)');
        DB::statement('CREATE INDEX customers_document_number_trgm_idx ON customers USING gin (document_number gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
