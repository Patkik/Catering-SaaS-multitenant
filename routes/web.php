<?php

use App\Http\Controllers\Central\OpsController;
use App\Http\Controllers\Central\TenantStatusController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified', 'role:Super Admin'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::get('admin/tenants/{tenant}/status', TenantStatusController::class)
    ->middleware(['auth', 'verified', 'role:Super Admin'])
    ->name('admin.tenant.status');

Route::prefix('admin/ops')
    ->middleware(['auth', 'verified', 'role:Super Admin'])
    ->group(function (): void {
        Route::get('/health', [OpsController::class, 'health'])->name('admin.ops.health');
        Route::get('/audit', [OpsController::class, 'audit'])->name('admin.ops.audit');
        Route::post('/backup/central', [OpsController::class, 'backupCentral'])->name('admin.ops.backup.central');
        Route::post('/backup/tenant/{tenant}', [OpsController::class, 'backupTenant'])->name('admin.ops.backup.tenant');
    });

require __DIR__.'/auth.php';
