<?php

use App\Http\Controllers\Api\Backoffice\UserController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:user']
], function () {
    Route::controller(UserController::class)->group(function () {
        Route::put('/{user}/restore', 'restore')->name('restore')->withTrashed();
        Route::post('export-csv', 'exportCsv')->name('export-csv');
        Route::put('{user}/direct-permissions', 'syncDirectPermissions')->name('sync-direct-permissions');
        Route::delete('{user}/permanently-destroy', 'permanentlyDestroy')->name('permanently-destroy')->withTrashed();
        Route::delete('bulk-destroy', 'bulkDestroy')->name('bulk-destroy');
        Route::put('/{user}/status', 'status')->name('status');
        Route::get('/by-role', 'getUsersByRole')->name('by-role');
        Route::post('/{user}/impersonate', 'impersonate')->name('impersonate');
        Route::post('/impersonate/leave', 'leaveImpersonation')->name('impersonate.leave');
    });

    Route::apiResource('/', UserController::class,  ['parameters' => ['' => 'user']]);
});
