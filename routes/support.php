<?php

use App\Http\Controllers\Api\Mobile\MemberController;
use App\Http\Controllers\Api\Support\AreaController;
use App\Http\Controllers\Api\Support\GuideController;
use App\Http\Controllers\Api\Support\GuideTestController;
use App\Http\Controllers\Api\Support\DirectoryController;
use App\Http\Controllers\Api\Support\IncidentTypeController;
use App\Http\Controllers\Api\Support\IncidentController;
use App\Http\Controllers\Api\Support\ChatPhotoController;
use App\Http\Controllers\Api\Support\ReportController;
use App\Http\Controllers\Api\Support\UnansweredQuestionController;
use App\Http\Controllers\Api\Support\AuthController;
use Illuminate\Support\Facades\Route;

Route::name('api.support.')->group(function () {

    // APP MÓVIL: cuenta de estudiante/docente con token
    Route::middleware(['auth:sanctum', 'member'])->group(function () {
        Route::get('support/me', [MemberController::class, 'me'])->name('me');
        Route::post('support/chat/photo', ChatPhotoController::class)
            ->middleware('throttle:10,1')->name('chat.photo');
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

        // Tipos de incidencia
        Route::get('incident-types/options', [IncidentTypeController::class, 'options'])
            ->middleware('permission:incident-type.view')->name('incident-types.options');
        Route::get('incident-types', [IncidentTypeController::class, 'index'])
            ->middleware('permission:incident-type.view')->name('incident-types.index');
        Route::post('incident-types', [IncidentTypeController::class, 'store'])
            ->middleware('permission:incident-type.create')->name('incident-types.store');
        Route::put('incident-types/{incidentType}', [IncidentTypeController::class, 'update'])
            ->middleware('permission:incident-type.edit')->name('incident-types.update');
        Route::delete('incident-types/{incidentType}', [IncidentTypeController::class, 'destroy'])
            ->middleware('permission:incident-type.delete')->name('incident-types.destroy');


        // Incidencias (bandeja)
        Route::get('incidents', [IncidentController::class, 'index'])
            ->middleware('permission:incident.view')->name('incidents.index');
        Route::get('incidents/{incident}', [IncidentController::class, 'show'])
            ->middleware('permission:incident.view')->name('incidents.show');
        Route::get('incidents/{incident}/assignees', [IncidentController::class, 'assignees'])
            ->middleware('permission:incident.respond')->name('incidents.assignees');
        Route::get('incidents/{incident}/photo', [IncidentController::class, 'photo'])
            ->middleware('permission:incident.respond')->name('incidents.photo');
        Route::post('incidents/{incident}/reply', [IncidentController::class, 'reply'])
            ->middleware('permission:incident.respond')->name('incidents.reply');
        Route::put('incidents/{incident}/assign', [IncidentController::class, 'assign'])
            ->middleware('permission:incident.respond')->name('incidents.assign');
        Route::put('incidents/{incident}/status', [IncidentController::class, 'status'])
            ->middleware('permission:incident.respond')->name('incidents.status');

        Route::get('reports/summary', [ReportController::class, 'summary'])
            ->middleware('permission:support-report.view');
        Route::get('reports/breakdown', [ReportController::class, 'breakdown'])
            ->middleware('permission:support-report.view');
        Route::get('reports/unanswered', [UnansweredQuestionController::class, 'index'])
            ->middleware('permission:support-report.view');
        Route::patch('reports/unanswered', [UnansweredQuestionController::class, 'status'])
            ->middleware('permission:support-report.view');
    });

    // Inicio de sesión con Google (público, con límite de intentos)
    Route::post('auth/google', [AuthController::class, 'google'])
        ->middleware('throttle:10,1')
        ->name('api.auth.google');
    // Cerrar sesión: revoca el token actual del miembro
    Route::post('auth/logout', [AuthController::class, 'logout'])
        ->middleware(['auth:sanctum', 'member', 'throttle:20,1']);
});
