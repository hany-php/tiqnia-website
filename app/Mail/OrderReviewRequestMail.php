<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderReviewRequestMail extends Mailable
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
            subject: (string) __('ui.mail_review_request_subject', [
                'reference' => $this->order->reference,
                'company' => $this->companyName,
            ], $locale),
        );
    }

    public function content(): Content
    {
        $locale = $this->order->locale === 'en' ? 'en' : 'ar';
        $prefix = $locale === 'en' ? '/en' : '';

        $products = $this->order->items
            ->filter(static fn ($item): bool => $item->product_slug !== '')
            ->unique('product_slug')
            ->map(static fn ($item): array => [
                'name' => $item->product_name,
                'url' => url($prefix.'/shop/'.$item->product_slug.'#product-reviews'),
            ])
            ->values()
            ->all();

        return new Content(
            view: 'emails.order-review-request',
            with: [
                'locale' => $locale,
                'order' => $this->order,
                'companyName' => $this->companyName,
                'products' => $products,
            ],
        );
    }
}
