<?php

declare(strict_types=1);

namespace App\Services;

use App\Mail\BackInStockMail;
use App\Models\Product;
use App\Models\StockAlert;
use App\Settings\NotificationSettings;
use App\Support\SafeLogContext;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

final class BackInStockAlertService
{
    public function __construct(
        private readonly NotificationSettings $notificationSettings,
        private readonly MailConfigManager $mailConfigManager,
        private readonly SeoMetaBuilder $seoMetaBuilder,
    ) {}

    public function subscribe(Product $product, string $email, string $locale, ?int $customerId = null): StockAlert
    {
        $normalizedEmail = mb_strtolower(trim($email));
        $normalizedLocale = $locale === 'en' ? 'en' : 'ar';

        $alert = StockAlert::query()->where('product_id', $product->id)
            ->where('email', $normalizedEmail)
            ->first();

        if ($alert instanceof StockAlert) {
            $alert->forceFill([
                'customer_id' => $customerId ?? $alert->customer_id,
                'locale' => $normalizedLocale,
                'notified_at' => null,
                'consent_accepted_at' => now(),
                'unsubscribe_token' => $alert->unsubscribe_token !== '' ? $alert->unsubscribe_token : Str::random(48),
            ])->save();

            return $alert;
        }

        return StockAlert::query()->create([
            'product_id' => $product->id,
            'customer_id' => $customerId,
            'email' => $normalizedEmail,
            'locale' => $normalizedLocale,
            'unsubscribe_token' => Str::random(48),
            'consent_accepted_at' => now(),
        ]);
    }

    public function unsubscribeByToken(string $token): bool
    {
        $trimmed = trim($token);

        if ($trimmed === '' || strlen($trimmed) < 16) {
            return false;
        }

        $deleted = StockAlert::query()
            ->where('unsubscribe_token', $trimmed)
            ->delete();

        return $deleted > 0;
    }

    /**
     * Dispatches pending alerts for a single restocked product.
     *
     * @return int number of notifications marked sent
     */
    public function notifyProductRestocked(Product $product): int
    {
        if (! $product->is_published || $product->stock_quantity <= 0) {
            return 0;
        }

        $pendingAlerts = StockAlert::query()
            ->pending()
            ->where('product_id', $product->id)
            ->get();

        if ($pendingAlerts->isEmpty()) {
            return 0;
        }

        try {
            $this->mailConfigManager->apply($this->notificationSettings);
        } catch (Throwable $exception) {
            Log::warning(
                'Failed to apply mail configuration for stock alerts.',
                SafeLogContext::exception($exception, ['product_id' => $product->id]),
            );

            return 0;
        }

        $baseUrl = rtrim($this->seoMetaBuilder->resolveOrigin(), '/');
        $sent = 0;

        foreach ($pendingAlerts as $alert) {
            $loc = $alert->locale === 'en' ? 'en' : 'ar';
            $productUrl = $baseUrl.$product->publicUrl($loc);
            $unsubscribeUrl = $baseUrl.($loc === 'en' ? '/en' : '').'/stock-alerts/unsubscribe/'.$alert->unsubscribe_token;

            try {
                Mail::to($alert->email)->send(new BackInStockMail(
                    product: $product,
                    productUrl: $productUrl,
                    unsubscribeUrl: $unsubscribeUrl,
                    localeCode: $loc,
                ));

                $alert->forceFill(['notified_at' => now()])->save();
                $sent++;
            } catch (Throwable $exception) {
                Log::warning(
                    'Failed to send back-in-stock alert email.',
                    SafeLogContext::exception($exception, [
                        'stock_alert_id' => $alert->id,
                        'product_id' => $product->id,
                    ]),
                );
            }
        }

        return $sent;
    }

    /**
     * Sweeps all pending alerts whose products are currently published and in stock.
     *
     * @return int total notifications sent
     */
    public function dispatchAllPending(): int
    {
        $productIds = StockAlert::query()
            ->pending()
            ->distinct()
            ->pluck('product_id');

        if ($productIds->isEmpty()) {
            return 0;
        }

        $products = Product::query()
            ->published()
            ->inStock()
            ->whereIn('id', $productIds)
            ->get();

        $total = 0;

        foreach ($products as $product) {
            $total += $this->notifyProductRestocked($product);
        }

        return $total;
    }
}
