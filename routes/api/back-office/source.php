<?php

use App\Http\Controllers\Api\Backoffice\SourceController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class]
], function () {
    Route::controller(SourceController::class)->group(function () {
        Route::put('/{source}/restore', 'restore')->name('restore')->withTrashed();
        Route::post('export-csv', 'exportCsv')->name('export-csv');
        Route::delete('{source}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
    });
    Route::apiResource('/', SourceController::class, ['parameters' => ['' => 'source']]);
});