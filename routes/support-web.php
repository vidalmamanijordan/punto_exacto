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
});
