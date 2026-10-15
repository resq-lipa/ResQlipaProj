<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Registration verification emails: "received" (waiting for the barangay to
 * approve) and "rejected" (with the official's reason). Approval sends the
 * WelcomeMail.
 */
class RegistrationStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $kind, // received | rejected
        public string $fullName,
        public string $barangay,
        public ?string $reason = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->kind === 'rejected'
            ? 'Your ResQ-Lipa registration was not approved'
            : 'Your ResQ-Lipa registration is waiting for verification');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.registration-status', text: 'emails.registration-status-text');
    }
}
