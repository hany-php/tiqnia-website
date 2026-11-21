<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Inquiry;
use App\Settings\NotificationSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InquiryNotificationMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Inquiry $inquiry,
        public readonly NotificationSettings $settings,
        public readonly ?string $serviceTitle = null,
    ) {}

    public function envelope(): Envelope
    {
        $prefix = trim($this->settings->email_subject_prefix) !== ''
            ? trim($this->settings->email_subject_prefix)
            : '[Tiqnia Lead]';

        return new Envelope(
            subject: $prefix.' '.$this->inquiry->name.' — '.($this->serviceTitle ?? (string) ($this->inquiry->service_slug ?: __('ui.contact_service_consultation'))),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.inquiry-notification',
            with: [
                'inquiry' => $this->inquiry,
                'serviceTitle' => $this->serviceTitle,
                'adminUrl' => url('/admin/inquiries/'.$this->inquiry->id.'/edit'),
            ],
        );
    }
}
