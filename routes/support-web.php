<?php

use Illuminate\Support\Facades\Route;

Route::prefix('support')->name('support.')->group(function () {

    Route::get('areas', function () {
        return inertia('Support/Areas/Index');
    })->middleware('permission:area.view')->name('areas.index');

    Route::get('guides', function () {
        return inertia('Support/Guides/Index');
    })->middleware('permission:guide.view')->name('guides.index');

    Route::get('directory', function () {
        return inertia('Support/Directory/Index');
    })->middleware('permission:directory.view')->name('directory.index');

    Route::get('incidents', function () {
        return inertia('Support/Incidents/Index');
    })->middleware('permission:incident.view')->name('incidents.index');

    Route::get('incident-types', function () {
        return inertia('Support/IncidentTypes/Index');
    })->middleware('permission:incident-type.view')->name('incident-types.index');

    Route::get('reports', function () {
        return inertia('Support/Reports/Index');
    })->middleware('permission:support-report.view')->name('reports.index');
});
