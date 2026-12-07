<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class OtpCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $recipientName,
        public readonly string $code,
        public readonly string $purposeLabel,
        public readonly int $expiryMinutes,
    ) {
    }

    public function envelope(): Envelope
    {
        $configuredFrom = trim((string) config('mail.from.address'));
        $smtpUser = trim((string) config('mail.mailers.smtp.username'));
        $fromAddress = ($configuredFrom !== ''
            && strtolower($configuredFrom) !== 'hello@example.com'
            && filter_var($configuredFrom, FILTER_VALIDATE_EMAIL))
            ? $configuredFrom
            : (filter_var($smtpUser, FILTER_VALIDATE_EMAIL) ? $smtpUser : 'noreply@laundryku.app');
        $fromName = trim((string) config('mail.from.name')) ?: 'LaundryKu';

        return new Envelope(
            from: new Address($fromAddress, $fromName),
            replyTo: [new Address($fromAddress, $fromName)],
            subject: "{$this->code} adalah kode verifikasi LaundryKu Anda",
        );
    }

    public function headers(): Headers
    {
        return new Headers(
            text: [
                'X-Entity-Ref-ID' => (string) Str::uuid(),
                'Auto-Submitted' => 'auto-generated',
                'X-Auto-Response-Suppress' => 'All',
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.otp-code',
            text: 'emails.otp-code-plain',
        );
    }
}
