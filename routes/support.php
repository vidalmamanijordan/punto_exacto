<?php

use App\Http\Controllers\Api\Mobile\MemberController;
use App\Http\Controllers\Api\Support\AreaController;
use App\Http\Controllers\Api\Support\GuideController;
use App\Http\Controllers\Api\Support\GuideTestController;
use App\Http\Controllers\Api\Support\DirectoryController;
use Illuminate\Support\Facades\Route;

Route::name('api.support.')->group(function () {

    // APP MÓVIL: cuenta de estudiante/docente con token
    Route::middleware(['auth:sanctum', 'member'])->group(function () {
        Route::get('support/me', [MemberController::class, 'me'])->name('me');
    });

    // PANEL: personal con sesión (las rutas llegan en las siguientes fases)
    Route::middleware('auth')->prefix('support')->name('panel.')->group(function () {

        Route::get('staff', [AreaController::class, 'staff'])
            ->middleware('permission:area.view')->name('staff');

        Route::get('areas', [AreaController::class, 'index'])
            ->middleware('permission:area.view')->name('areas.index');

        Route::post('areas', [AreaController::class, 'store'])
            ->middleware('permission:area.create')->name('areas.store');

        Route::get('areas/{area}', [AreaController::class, 'show'])
            ->middleware('permission:area.view')->name('areas.show');

        Route::put('areas/{area}', [AreaController::class, 'update'])
            ->middleware('permission:area.edit')->name('areas.update');

        Route::delete('areas/{area}', [AreaController::class, 'destroy'])
            ->middleware('permission:area.delete')->name('areas.destroy');

        Route::put('areas/{area}/users', [AreaController::class, 'syncUsers'])
            ->middleware('permission:area.edit')->name('areas.users');

        // Guías
        Route::get('guides/areas', [GuideController::class, 'areas'])
            ->middleware('permission:guide.view')->name('guides.areas');

        Route::post('guides/test', GuideTestController::class)
            ->middleware('permission:guide.view')->name('guides.test');

        Route::get('guides', [GuideController::class, 'index'])
            ->middleware('permission:guide.view')->name('guides.index');

        Route::post('guides', [GuideController::class, 'store'])
            ->middleware('permission:guide.create')->name('guides.store');

        Route::get('guides/{guide}', [GuideController::class, 'show'])
            ->middleware('permission:guide.view')->name('guides.show');

        Route::put('guides/{guide}', [GuideController::class, 'update'])
            ->middleware('permission:guide.edit')->name('guides.update');

        Route::delete('guides/{guide}', [GuideController::class, 'destroy'])
            ->middleware('permission:guide.delete')->name('guides.destroy');

        // Directorio
        Route::get('directory', [DirectoryController::class, 'index'])
            ->middleware('permission:directory.view')->name('directory.index');

        Route::get('directory/imports', [DirectoryController::class, 'imports'])
            ->middleware('permission:directory.view')->name('directory.imports');

        Route::post('directory/import', [DirectoryController::class, 'import'])
            ->middleware('permission:directory.import')->name('directory.import');
    });
});
