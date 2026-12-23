<?php

namespace Gamino\Panel\Modules\Core\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminAlertMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public string $alertTitle,
        public ?string $alertBody = null,
        public ?string $actionUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->alertTitle,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'core::emails.admin-alert',
        );
    }
}
