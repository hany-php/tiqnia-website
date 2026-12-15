<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Customer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class CustomerPasswordResetMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Customer $customer,
        public readonly string $resetUrl,
        public readonly string $mailLocale,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: (string) __('ui.customer_reset_email_subject', locale: $this->mailLocale),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.customer-password-reset',
            with: [
                'customerName' => $this->customer->name,
                'resetUrl' => $this->resetUrl,
                'mailLocale' => $this->mailLocale,
            ],
        );
    }
}
