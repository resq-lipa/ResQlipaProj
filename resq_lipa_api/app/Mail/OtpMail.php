<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * One-time code email. $purpose picks the wording: registration,
 * password_reset, password_change or account_deletion.
 */
class OtpMail extends Mailable
{
    use Queueable, SerializesModels;

    private const PURPOSES = [
        'registration' => [
            'subject' => 'Verify your email to finish creating your ResQ-Lipa account',
            'heading' => 'Verify your email',
            'intro' => 'Welcome to ResQ-Lipa! Enter this code in the app to finish creating your account.',
            'note' => "If you didn't sign up for ResQ-Lipa, you can ignore this email and no account will be created.",
        ],
        'password_reset' => [
            'subject' => 'Your ResQ-Lipa password reset code',
            'heading' => 'Reset your password',
            'intro' => 'We received a request to reset the password for your ResQ-Lipa account. Enter this code to choose a new one.',
            'note' => "If you didn't ask to reset your password, ignore this email. Your password stays the same.",
        ],
        'password_change' => [
            'subject' => 'Confirm your ResQ-Lipa password change',
            'heading' => 'Confirm your password change',
            'intro' => 'Enter this code in the app to confirm changing your password.',
            'note' => "If you didn't try to change your password, someone may know it. Reset it from the login screen right away.",
        ],
        'account_deletion' => [
            'subject' => 'Confirm deleting your ResQ-Lipa account',
            'heading' => 'Confirm account deletion',
            'intro' => 'Enter this code in the app to permanently delete your ResQ-Lipa account. Your ID photos and profile are deleted; reports you already sent stay on record for the city without your name or contact number.',
            'note' => "If you didn't ask to delete your account, don't share this code. Your account stays as it is.",
        ],
    ];

    public function __construct(
        public string $otp,
        public string $fullName,
        public string $purpose = 'registration',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->copy()['subject']);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.otp',
            text: 'emails.otp-text',
            with: $this->copy() + ['minutes' => 5],
        );
    }

    private function copy(): array
    {
        return self::PURPOSES[$this->purpose] ?? self::PURPOSES['registration'];
    }
}
