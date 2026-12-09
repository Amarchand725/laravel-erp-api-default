<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\GenericController;
use App\Http\Controllers\EsignatureWebhookController;
use App\Http\Middleware\BrandAccessMiddleware;
use App\Http\Middleware\UserGuardMiddleware;

Route::get('/', [GenericController::class, 'apiPrefixRoute']);

Route::group(['prefix' => 'v1', 'middleware' => [BrandAccessMiddleware::class]], function () {
    Route::group(['prefix' => 'brands'], function () {
    });
});
Route::group(['prefix' => 'back-offices'], function () {
    Route::group(['middleware' => ['auth:sanctum', UserGuardMiddleware::class]], function () {
        Route::get('bankrupt-types', [GenericController::class, 'bankruptTypes']);
    });
});

//E-Signature webhooks
Route::prefix('webhook')->group(function () {
    Route::post('/esignature', [EsignatureWebhookController::class, 'handle']);
});