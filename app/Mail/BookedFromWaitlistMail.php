<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Takes plain values rather than models: a queued model is re-fetched in the worker,
 * where there's no current studio for its scope.
 */
class BookedFromWaitlistMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $studioName,
        public string $className,
        public string $startsAt,
        public string $bookingsUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __("A place opened: you're booked on :class", ['class' => $this->className]),
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.booked-from-waitlist');
    }
}
