<?php

use App\Http\Controllers\DeveloperController;
use App\Http\Controllers\UnsubscribeController;
use App\Http\Controllers\WebHookController;
use Illuminate\Support\Facades\Route;

use Illuminate\Support\Facades\Mail;
use App\Mail\TestMail;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/test-mail', function () {
    Mail::to('abdul.sami@inoviotech.com')->queue(new TestMail());
    return 'Test email sent';
});

Route::get('/unsubscribe/{unsubscribe_token}', [UnsubscribeController::class, 'unsubscribe'])->name('unsubscribe');

Route::get('/get_and_merge_users', [DeveloperController::class, 'getUsers']);
Route::get('/inserting_data', [DeveloperController::class, 'insertingData']);
Route::get('/deleting_data', [DeveloperController::class, 'deletingData']);
Route::get('/update_created_at', [DeveloperController::class, 'updateCreatedAt']);
Route::get('/send_email', [DeveloperController::class, 'sendEmails']);
Route::get('/e_sign_template', [DeveloperController::class, 'eSignatureTemplate']);

Route::post(
    'esign/webhook/{contract}',
    [WebHookController::class, 'webhook']
)->name('system.esign-webhook-response');

Route::get('/{any}', function () {
    abort(404);
})->where('any', '(\.env|\.git|storage/.*)');