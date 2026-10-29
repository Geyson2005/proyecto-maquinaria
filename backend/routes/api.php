<?php

use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AvailabilityController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\EquipmentController;
use App\Http\Controllers\Api\V1\EquipmentFileController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('health');

Route::prefix('v1')->name('v1.')->group(function (): void {
    Route::post('auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:20,1')
        ->name('auth.login');

    Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');

        Route::middleware('throttle:120,1')->group(function (): void {
            Route::patch('users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
            Route::patch('users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
            Route::apiResource('users', UserController::class)->except('destroy');

            Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

            Route::patch('customers/{customer}/deactivate', [CustomerController::class, 'deactivate'])->name('customers.deactivate');
            Route::patch('customers/{customer}/activate', [CustomerController::class, 'activate'])->name('customers.activate');
            Route::get('customers/{customer}/rentals', [CustomerController::class, 'rentals'])->name('customers.rentals');
            Route::apiResource('customers', CustomerController::class)->except('destroy');

            Route::patch('categories/{category}/status', [CategoryController::class, 'status'])->name('categories.status');
            Route::apiResource('categories', CategoryController::class);

            Route::get('availability', [AvailabilityController::class, 'index'])->name('availability.index');
            Route::get('equipment/{equipment}/availability', [AvailabilityController::class, 'equipment'])->name('equipment.availability');
            Route::get('equipment/{equipment}/calendar', [AvailabilityController::class, 'calendar'])->name('equipment.calendar');
            Route::get('equipment/{equipment}/history', [EquipmentController::class, 'history'])->name('equipment.history');
            Route::patch('equipment/{equipment}/status', [EquipmentController::class, 'status'])->name('equipment.status');
            Route::get('equipment/{equipment}/files', [EquipmentFileController::class, 'index'])->name('equipment.files.index');
            Route::post('equipment/{equipment}/files', [EquipmentFileController::class, 'store'])->name('equipment.files.store');
            Route::get('equipment/{equipment}/files/{file}', [EquipmentFileController::class, 'download'])->name('equipment.files.download');
            Route::apiResource('equipment', EquipmentController::class)->except('destroy');
        });
    });
});