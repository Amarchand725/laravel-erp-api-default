<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendUserCredentialsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $user;
    public $password;

    public function __construct($user, $password)
    {
        $this->user = $user;
        $this->password = $password;
    }

    public function handle()
    {
        try {
            $portalUrl = rtrim(env('FRONT_APP_URL'), '/') . '/login';

            $mgService = new \App\Services\MailgunService();

            $htmlBody = view('emails.user.portal-credentials', [
                'user' => $this->user,
                'password' => $this->password,
                'portalUrl' => $portalUrl
            ])->render();

            $mgService->sendEmail(
                $this->user->email,
                'Your Portal Credentials',
                $htmlBody
            );

        } catch (\Throwable $e) {
            Log::error('Credential email failed', [
                'user_id' => $this->user->id,
                'email' => $this->user->email,
                'error' => $e->getMessage()
            ]);

            throw $e; // IMPORTANT → allows queue retry
        }
    }
}