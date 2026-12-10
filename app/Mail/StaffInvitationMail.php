<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Takes plain values rather than the invitation: a queued model is re-fetched in the
 * worker, where there's no current studio for its scope.
 */
class StaffInvitationMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $studioName,
        public ?string $inviterName,
        public string $acceptUrl,
        public int $lifetimeDays,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Join :studio as an instructor', ['studio' => $this->studioName]),
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.staff-invitation');
    }
}
