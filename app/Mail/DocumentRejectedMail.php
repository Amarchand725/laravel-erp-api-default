<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DocumentRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $modelTitle;
    public $modelReason;
    public $customerName;
    public $assignee;

    public function __construct($modelTitle, $modelReason, $customerName, $assignee)
    {
        $this->modelTitle = $modelTitle;
        $this->modelReason = $modelReason;
        $this->customerName = $customerName;
        $this->assignee = $assignee;
    }

    public function build()
    {
        return $this->subject('Your document has been rejected')
            ->markdown('emails.lead.rejected-document')
            ->with([
                'user'  => $this->assignee,
                'customerName'  => $this->customerName,
                'documentTitle'  => $this->modelTitle,
                'reason'  => $this->modelReason,
            ]);
    }
}
