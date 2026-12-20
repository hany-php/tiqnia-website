<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use App\Settings\StoreSettings;
use Illuminate\Support\Facades\DB;

final class ShipmentService
{
    public const OTHER_CARRIER = '__other';

    public function __construct(
        private readonly StoreSettings $storeSettings,
    ) {}

    /**
     * Carrier options (name => name) from store settings, plus an "other" free-text option.
     *
     * @return array<string, string>
     */
    public function carrierOptions(): array
    {
        $options = [];

        foreach ($this->storeSettings->shipping_carriers as $carrier) {
            $name = trim((string) $carrier);
            if ($name !== '') {
                $options[$name] = $name;
            }
        }

        $options[self::OTHER_CARRIER] = (string) __('ui.admin_shipment_carrier_other');

        return $options;
    }

    /**
     * Records (or updates) shipment details. First recording stamps shipped_at.
     */
    public function record(Order $order, string $carrier, ?string $otherCarrier, string $trackingNumber): Order
    {
        $name = $carrier === self::OTHER_CARRIER ? trim((string) $otherCarrier) : trim($carrier);

        return DB::transaction(static function () use ($order, $name, $trackingNumber): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $locked->forceFill([
                'carrier_name' => $name !== '' ? mb_substr($name, 0, 80) : null,
                'tracking_number' => trim($trackingNumber) !== '' ? mb_substr(trim($trackingNumber), 0, 80) : null,
                'shipped_at' => $locked->shipped_at ?? now(),
            ])->save();

            return $locked->fresh() ?? $locked;
        });
    }
}
