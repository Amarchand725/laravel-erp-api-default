<?php

use App\Http\Controllers\Api\Backoffice\ActivityLogController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth:sanctum', UserGuardMiddleware::class, 'permission.actions:log-activity']], function () {
    Route::apiResource('/', ActivityLogController::class, ['parameters' => ['' => 'activity']]);
});
