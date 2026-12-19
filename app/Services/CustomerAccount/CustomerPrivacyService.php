<?php

declare(strict_types=1);

namespace App\Services\CustomerAccount;

use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\StockAlert;
use Illuminate\Support\Facades\DB;

final class CustomerPrivacyService
{
    /**
     * Builds a portable JSON export of the customer's personal data (PDPL 151/2020).
     */
    public function exportPayloadJson(Customer $customer): string
    {
        $customer->load(['addresses', 'orders.items', 'wishlistItems.product']);

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'profile' => [
                'name' => $customer->name,
                'phone' => $customer->phone,
                'email' => $customer->email,
                'locale' => $customer->locale,
                'consent_accepted_at' => $customer->consent_accepted_at?->toIso8601String(),
                'created_at' => $customer->created_at?->toIso8601String(),
            ],
            'addresses' => $customer->addresses->map(static fn (CustomerAddress $a): array => [
                'label' => $a->label,
                'recipient_name' => $a->recipient_name,
                'phone' => $a->phone,
                'city' => $a->city,
                'address_line' => $a->address_line,
                'notes' => $a->notes,
                'is_default' => $a->is_default,
            ])->values()->all(),
            'orders' => $customer->orders->map(static fn (Order $o): array => [
                'reference' => $o->reference,
                'status' => $o->status->value,
                'fulfilment' => $o->fulfilment->value,
                'subtotal_piasters' => $o->subtotal,
                'delivery_fee_piasters' => $o->delivery_fee,
                'total_piasters' => $o->total,
                'created_at' => $o->created_at?->toIso8601String(),
                'items' => $o->items->map(static fn ($i): array => [
                    'product_name' => $i->product_name,
                    'quantity' => $i->quantity,
                    'unit_price_piasters' => $i->unit_price,
                    'line_total_piasters' => $i->line_total,
                ])->values()->all(),
            ])->values()->all(),
            'wishlist_products' => $customer->wishlistItems->map(static fn ($w): array => [
                'product_id' => $w->product_id,
                'slug' => $w->product?->slug,
                'added_at' => $w->created_at?->toIso8601String(),
            ])->values()->all(),
        ];

        return json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '{}';
    }

    /**
     * Preserves closed order accounting totals while redacting personal data (PDPL 151/2020).
     */
    public function redactAndDelete(Customer $customer): void
    {
        DB::transaction(static function () use ($customer): void {
            Order::query()
                ->where('customer_id', $customer->id)
                ->update([
                    'customer_id' => null,
                    'customer_name' => 'Deleted Customer',
                    'customer_phone' => 'REDACTED',
                    'customer_email' => null,
                    'delivery_address' => null,
                ]);

            StockAlert::query()
                ->where('customer_id', $customer->id)
                ->orWhere('email', mb_strtolower(trim($customer->email)))
                ->delete();

            $customer->delete();
        });
    }
}
