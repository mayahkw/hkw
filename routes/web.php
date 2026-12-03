<?php

use App\Http\Controllers\CompanyModulePageController;
use App\Http\Controllers\FederatedLoginController;
use App\Http\Controllers\ModuleExampleNoteController;
use App\Http\Controllers\TenantModuleAdminController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'appName' => config('app.name'),
        'loginUrl' => route('login', absolute: false),
        'modulesUrl' => route('web.modules.index', absolute: false),
    ]);
})->name('home');

Route::get('/login', [FederatedLoginController::class, 'show'])->name('login');
Route::post('/auth/{provider}/start', [FederatedLoginController::class, 'start'])
    ->middleware('throttle:20,1')->block(30, 10)->name('auth.start');
Route::get('/auth/{provider}/callback', [FederatedLoginController::class, 'callback'])
    ->middleware('throttle:30,1')->block(30, 10)->name('auth.callback');
Route::post('/logout', [FederatedLoginController::class, 'logout'])
    ->block(30, 10)->name('auth.logout');

Route::middleware('auth:web')->scopeBindings()->group(function (): void {
    Route::get('/modules', [CompanyModulePageController::class, 'index'])->name('web.modules.index');
    Route::get('/tenants/{tenant}/module-controls', [TenantModuleAdminController::class, 'show'])
        ->name('web.tenants.module-controls.show');
    Route::put('/tenants/{tenant}/module-controls/{module}', [TenantModuleAdminController::class, 'update'])
        ->where('module', '[a-z][a-z0-9-]{0,63}')->name('web.tenants.module-controls.update');
    Route::get('/tenants/{tenant}/companies/{company}/module-permissions', [TenantModuleAdminController::class, 'showFeatures'])
        ->name('web.tenants.module-permissions.show');
    Route::put('/tenants/{tenant}/companies/{company}/module-permissions/{module}/{feature}/users/{memberId}', [TenantModuleAdminController::class, 'updateFeature'])
        ->where(['module' => '[a-z][a-z0-9-]{0,63}', 'feature' => '[a-z][a-z0-9-]{0,63}'])
        ->whereNumber('memberId')->name('web.tenants.module-permissions.update');

    Route::prefix('/tenants/{tenant}/companies/{company}/modules')->group(function (): void {
        Route::get('/', [CompanyModulePageController::class, 'show'])->name('web.companies.modules.show');
        Route::put('/activation/{module}', [CompanyModulePageController::class, 'update'])
            ->where('module', '[a-z][a-z0-9-]{0,63}')->name('web.companies.modules.update');
        Route::get('/example-notes', [ModuleExampleNoteController::class, 'show'])->name('web.modules.example-notes.show');
        Route::put('/example-notes', [ModuleExampleNoteController::class, 'update'])->name('web.modules.example-notes.update');
    });
});
