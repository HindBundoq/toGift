<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class FeedbackMail extends Mailable
{
    public function __construct(public array $feedback) {}

    public function envelope(): Envelope
    {
        // The sender stays the configured address; the visitor is only a reply target.
        $email = $this->feedback['email'] ?? null;

        return new Envelope(
            subject: 'toGift feedback',
            replyTo: $email ? [new Address($email, $this->feedback['name'] ?? null)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(text: 'emails.feedback');
    }
}
