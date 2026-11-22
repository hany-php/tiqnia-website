<?php

declare(strict_types=1);

namespace App\Services;

use App\Settings\GeneralSettings;

// Target path in repo: app/Services/WhatsAppLinkBuilder.php
//
// Builds wa.me links with a prefilled message. The WhatsApp number is
// read from GeneralSettings (spatie/laravel-settings), injected like
// InquirySubmissionService injects NotificationSettings. It is NEVER
// hardcoded here — the configured value is 201055465603 (Hany, 22 Nov 2026).

final class WhatsAppLinkBuilder
{
    public function __construct(
        private readonly GeneralSettings $generalSettings,
    ) {}

    /**
     * Link for a product page. The message contains the product name and
     * the product URL, so Hany knows what the customer asks about
     * without them typing anything.
     */
    public function forProduct(string $productName, string $productUrl, string $locale = 'ar'): string
    {
        $message = (string) __('ui.store_whatsapp_product_message', [
            'product' => $productName,
            'url' => $productUrl,
        ], $locale);

        return $this->build($message);
    }

    /**
     * Generic link with any prefilled message. Returns an empty string
     * when no WhatsApp number is configured — the view must hide the
     * button then, instead of linking to a wrong number.
     */
    public function build(string $message): string
    {
        $number = $this->digitsOnlyNumber();

        if ($number === '') {
            return '';
        }

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }

    private function digitsOnlyNumber(): string
    {
        return preg_replace('/[^0-9]/', '', $this->generalSettings->whatsapp_number) ?? '';
    }
}
