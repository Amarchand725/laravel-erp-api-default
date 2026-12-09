<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CustomerCredentialEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $plainPassword;

    public function __construct($user, $plainPassword)
    {
        $this->user = $user;
        $this->plainPassword = $plainPassword;
    }

    public function build()
    {
        return $this->subject('Your Portal Login Credentials')
            ->markdown('emails.user.customer-portal-credentials')
            ->with([
                'user'      => $this->user,
                'password'  => $this->plainPassword,
                'portalUrl' => rtrim(config('system.client_login_portal_base_url'), '/') . '/login',
            ]);
    }
}
