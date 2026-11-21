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

class InquiryAutoReplyMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Inquiry $inquiry,
        public readonly NotificationSettings $settings,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->inquiry->locale === 'en'
            ? $this->settings->auto_reply_subject_en
            : $this->settings->auto_reply_subject_ar;

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        $body = $this->inquiry->locale === 'en'
            ? $this->settings->auto_reply_body_en
            : $this->settings->auto_reply_body_ar;

        return new Content(
            view: 'emails.inquiry-auto-reply',
            with: [
                'inquiry' => $this->inquiry,
                'bodyText' => $body,
                'isRtl' => $this->inquiry->locale !== 'en',
            ],
        );
    }
}
