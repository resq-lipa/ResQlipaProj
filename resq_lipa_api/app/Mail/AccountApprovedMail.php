<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $fullName) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your ResQ-Lipa Account Has Been Approved');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.approved');
    }
}