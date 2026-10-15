<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Sent when a resident's account becomes active: right after email verification, or when their barangay approves it. */
class WelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $fullName,
        public string $username,
        public string $barangay,
        public bool $approved = false, // true when the barangay just approved it
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your ResQ-Lipa account is ready');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.welcome', text: 'emails.welcome-text');
    }
}
