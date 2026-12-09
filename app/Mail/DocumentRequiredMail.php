<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class DocumentRequiredMail extends Mailable
{
    use Queueable, SerializesModels;

    public $modelTitle;
    public $modelReason;
    public $customerName;
    public $user;

    public function __construct($modelTitle, $modelReason, $customerName, $user)
    {
        $this->modelTitle = $modelTitle;
        $this->modelReason = $modelReason;
        $this->customerName = $customerName;
        $this->user = $user;
    }

    public function build()
    {
        return $this->subject('An additional document is required.')
            ->markdown('emails.lead.required-document')
            ->with([
                'user'  => $this->user,
                'customerName'  => $this->customerName,
                'documentTitle'  => $this->modelTitle,
                'reason'  => $this->modelReason,
            ]);
    }
}
