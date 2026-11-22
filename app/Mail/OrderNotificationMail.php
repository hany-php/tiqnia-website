<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use App\Settings\NotificationSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// Target path in repo: app/Mail/OrderNotificationMail.php
// Pattern copied from App\Mail\InquiryNotificationMail (same constructor
// shape: model + NotificationSettings). The recipient is the same
// NotificationSettings recipient_email used for inquiries — no new
// recipient setting in 7a. A Blade view resources/views/emails/order-notification.blade.php
// must be added (copy the inquiry notification view pattern; NOT verified
// in this draft — see README § "could NOT verify").

class OrderNotificationMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Order $order,
        public readonly NotificationSettings $notificationSettings,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'طلب جديد من المتجر: '.$this->order->reference,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-notification',
            with: [
                'order' => $this->order,
                'adminUrl' => url('/admin/orders/'.$this->order->id.'/edit'),
            ],
        );
    }
}
