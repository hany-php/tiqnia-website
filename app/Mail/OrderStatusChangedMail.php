<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusChangedMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Order $order,
        public readonly string $companyName,
    ) {}

    public function envelope(): Envelope
    {
        $locale = $this->order->locale === 'en' ? 'en' : 'ar';

        return new Envelope(
            subject: (string) __('ui.mail_order_status_subject', [
                'reference' => $this->order->reference,
                'status' => $this->order->status->getLabel(),
                'company' => $this->companyName,
            ], $locale),
        );
    }

    public function content(): Content
    {
        $locale = $this->order->locale === 'en' ? 'en' : 'ar';
        $prefix = $locale === 'en' ? '/en' : '';

        return new Content(
            view: 'emails.order-status-changed',
            with: [
                'locale' => $locale,
                'order' => $this->order,
                'companyName' => $this->companyName,
                'orderUrl' => url($prefix.'/order/'.$this->order->reference),
            ],
        );
    }
}
