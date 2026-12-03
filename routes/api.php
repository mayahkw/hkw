<?php

use App\Http\Controllers\BranchController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CompanyModuleController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\TenantModuleAdminController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', fn () => response()->json(['status' => 'ok']))
        ->name('api.v1.health');

    Route::middleware('auth:sanctum')->scopeBindings()->name('api.v1.')->group(function (): void {
        Route::get('/tenants/{tenant}', [TenantController::class, 'show'])->name('tenants.show');
        Route::get('/tenants/{tenant}/module-controls', [TenantModuleAdminController::class, 'index'])
            ->name('tenants.module-controls.index');
        Route::put('/tenants/{tenant}/module-controls/{module}', [TenantModuleAdminController::class, 'update'])
            ->where('module', '[a-z][a-z0-9-]{0,63}')->name('tenants.module-controls.update');
        Route::put('/tenants/{tenant}/companies/{company}/module-controls/{module}/features/{feature}/users/{memberId}', [TenantModuleAdminController::class, 'updateFeature'])
            ->where(['module' => '[a-z][a-z0-9-]{0,63}', 'feature' => '[a-z][a-z0-9-]{0,63}'])
            ->whereNumber('memberId')->name('tenants.module-controls.features.update');
        Route::get('/tenants/{tenant}/companies/{company}', [CompanyController::class, 'show'])->name('companies.show');
        Route::get('/tenants/{tenant}/companies/{company}/modules', [CompanyModuleController::class, 'index'])
            ->name('companies.modules.index');
        Route::put('/tenants/{tenant}/companies/{company}/modules/{module}', [CompanyModuleController::class, 'update'])
            ->where('module', '[a-z][a-z0-9-]{0,63}')->name('companies.modules.update');
        Route::get('/tenants/{tenant}/companies/{company}/branches/{branch}', [BranchController::class, 'show'])
            ->name('branches.show');
        Route::patch('/tenants/{tenant}/companies/{company}/branches/{branch}', [BranchController::class, 'update'])
            ->name('branches.update');
    });
});
