<?php

use App\Http\Controllers\Api\Backoffice\RoleStatusController;
use App\Http\Middleware\UserGuardMiddleware;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth:sanctum', UserGuardMiddleware::class]], function () {
    Route::apiResource('/', RoleStatusController::class, ['parameters' => ['' => 'roleStatus']])
        ->middleware('permission:roleStatus');
});