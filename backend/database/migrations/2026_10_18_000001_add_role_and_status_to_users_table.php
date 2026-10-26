<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // El default solo sirve para filas existentes; se elimina abajo
            // para que todo usuario nuevo declare su rol explícitamente.
            $table->string('role', 30)->default('rental_manager')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
            $table->timestamp('last_login_at')->nullable()->after('is_active');

            $table->index('role', 'users_role_idx');
            $table->index('is_active', 'users_is_active_idx');
        });

        DB::statement(
            "ALTER TABLE users ADD CONSTRAINT users_role_check
            CHECK (role IN ('admin', 'rental_manager', 'maintenance_technician', 'assistant'))"
        );

        DB::statement('ALTER TABLE users ALTER COLUMN role DROP DEFAULT');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_role_idx');
            $table->dropIndex('users_is_active_idx');
            $table->dropColumn(['role', 'is_active', 'last_login_at']);
        });
    }
};
