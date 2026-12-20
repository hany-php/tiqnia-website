<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Mail\OrderReviewRequestMail;
use App\Mail\OrderStatusChangedMail;
use App\Models\Order;
use App\Settings\GeneralSettings;
use App\Settings\NotificationSettings;
use App\Settings\StoreSettings;
use App\Support\SafeLogContext;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class OrderCustomerMailer
{
    /** @var list<OrderStatus> */
    private const NOTIFIABLE_STATUSES = [
        OrderStatus::Confirmed,
        OrderStatus::OutForDelivery,
        OrderStatus::Delivered,
        OrderStatus::Cancelled,
    ];

    public function __construct(
        private readonly StoreSettings $storeSettings,
        private readonly GeneralSettings $generalSettings,
        private readonly NotificationSettings $notificationSettings,
        private readonly MailConfigManager $mailConfigManager,
    ) {}

    public function sendStatusUpdate(Order $order): bool
    {
        if (! $this->storeSettings->status_emails_enabled) {
            return false;
        }

        if (! in_array($order->status, self::NOTIFIABLE_STATUSES, true)) {
            return false;
        }

        $email = trim((string) ($order->customer_email ?? ''));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $locale = $order->locale === 'en' ? 'en' : 'ar';
        $companyName = $this->companyName($locale);

        try {
            $this->mailConfigManager->apply($this->notificationSettings);
            Mail::to($email)->send(new OrderStatusChangedMail($order, $companyName));

            return true;
        } catch (Throwable $exception) {
            Log::warning(
                'Failed to send order status notification email.',
                SafeLogContext::exception($exception, ['order_id' => $order->id]),
            );

            return false;
        }
    }

    public function dispatchPendingReviewRequests(int $limit = 50): int
    {
        if (! $this->storeSettings->review_request_enabled) {
            return 0;
        }

        $days = max(1, min(60, (int) $this->storeSettings->review_request_days));
        $cutoff = now()->subDays($days);

        $orders = Order::query()
            ->with('items')
            ->where('status', OrderStatus::Delivered->value)
            ->whereNull('review_requested_at')
            ->whereNotNull('customer_email')
            ->where('customer_email', '!=', '')
            ->whereNotNull('delivered_at')
            ->where('delivered_at', '<=', $cutoff)
            ->orderBy('id')
            ->limit(max(1, min(200, $limit)))
            ->get();

        $sent = 0;

        foreach ($orders as $order) {
            $email = trim((string) $order->customer_email);
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || $order->items->isEmpty()) {
                continue;
            }

            $locale = $order->locale === 'en' ? 'en' : 'ar';

            try {
                $this->mailConfigManager->apply($this->notificationSettings);
                Mail::to($email)->send(new OrderReviewRequestMail($order, $this->companyName($locale)));
                $order->forceFill(['review_requested_at' => now()])->saveQuietly();
                $sent++;
            } catch (Throwable $exception) {
                Log::warning(
                    'Failed to send order review request email.',
                    SafeLogContext::exception($exception, ['order_id' => $order->id]),
                );
            }
        }

        return $sent;
    }

    private function companyName(string $locale): string
    {
        $name = trim((string) ($this->generalSettings->company_name[$locale] ?? ''));
        if ($name !== '') {
            return $name;
        }

        return $locale === 'en' ? 'Tiqnia' : 'تقنية';
    }
}
