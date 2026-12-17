<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Product;
use App\Settings\GeneralSettings;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BackInStockMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Product $product,
        public readonly string $productUrl,
        public readonly string $unsubscribeUrl,
        public readonly string $localeCode,
    ) {}

    public function envelope(): Envelope
    {
        $loc = $this->localeCode === 'en' ? 'en' : 'ar';
        $productName = (string) $this->product->getTranslation('name', $loc, true);
        $generalSettings = app(GeneralSettings::class);
        $companyName = $generalSettings->localizedValue($generalSettings->company_name, $loc);

        return new Envelope(
            subject: (string) __('ui.stock_alert_mail_subject', [
                'product' => $productName,
                'company' => $companyName,
            ], locale: $loc),
        );
    }

    public function content(): Content
    {
        $loc = $this->localeCode === 'en' ? 'en' : 'ar';
        $generalSettings = app(GeneralSettings::class);
        $companyName = $generalSettings->localizedValue($generalSettings->company_name, $loc);

        return new Content(
            view: 'emails.back-in-stock',
            with: [
                'isRtl' => $loc === 'ar',
                'localeCode' => $loc,
                'companyName' => $companyName,
                'productName' => (string) $this->product->getTranslation('name', $loc, true),
                'formattedPrice' => $this->product->sale_price > 0
                    ? Money::format($this->product->sale_price, $loc)
                    : (string) __('ui.store_price_on_request', locale: $loc),
                'productUrl' => $this->productUrl,
                'unsubscribeUrl' => $this->unsubscribeUrl,
            ],
        );
    }
}
