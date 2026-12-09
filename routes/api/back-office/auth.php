<?php

use App\Http\Controllers\Api\Backoffice\ActivityLogController;
use App\Http\Controllers\Api\Backoffice\AuthController;
use App\Http\Middleware\UserGuardMiddleware;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Api\Backoffice\TwoFactorController;

Route::middleware('throttle:60,1')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    // Route::post('logout', [AuthController::class, 'logout']);
});

Route::group(['middleware' => ['auth:sanctum', UserGuardMiddleware::class]], function () {
    Route::post('create', [AuthController::class, 'create']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('profile', [AuthController::class, 'profile']);
    Route::put('profile-update', [AuthController::class, 'updateProfile']);
    Route::put('change-password', [AuthController::class, 'changePassword']);
    Route::get('meetings', [AuthController::class, 'meetings']);

    Route::get('log-activity', [ActivityLogController::class, 'index']);

    // auth()->user()->update([
    //     'onesignal_player_id' => $request->onesignal_player_id,
    // ]);
});

Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('reset-password', [AuthController::class, 'resetPassword']);

Route::middleware('auth:sanctum')->post('save-player-id', function (Request $request) {
    auth()->user()->update([
        'onesignal_player_id' => $request->onesignal_player_id,
    ]);

    return response()->json(['status' => true, 'message' => 'success']);
});


/*
|--------------------------------------------------------------------------
| Two Factor Authentication
|--------------------------------------------------------------------------
*/

// Public login verification
Route::middleware('throttle:5,1')->group(function () {
    Route::post(
        '2fa/verify-login',
        [AuthController::class, 'verifyTwoFactorLogin']
    );
});

// Authenticated user 2FA settings
Route::middleware([
    'auth:sanctum',
    UserGuardMiddleware::class,
    'throttle:10,1',
])->prefix('2fa')->group(function () {

    Route::get('status', [TwoFactorController::class, 'status']);

    Route::post('setup', [TwoFactorController::class, 'setup']);

    Route::post('confirm', [TwoFactorController::class, 'confirm']);

    Route::post('disable', [TwoFactorController::class, 'disable']);

    Route::post(
        'recovery-codes/regenerate',
        [TwoFactorController::class, 'regenerateRecoveryCodes']
    );
});
