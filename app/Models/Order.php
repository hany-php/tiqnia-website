<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Target path in repo: app/Models/Order.php
// Pattern copied from App\Models\Inquiry (Fillable attribute + casts).
// Money: integer piasters. No card data is ever stored on this model.
//
// NOTE (22 Nov 2026): the casts live in the $casts PROPERTY, not the
// casts() method. Larastan 3.15 (parseModelCastsMethod: false) builds a
// model without running its constructor, so the casts() method is never
// merged into $casts and the enum casts become invisible to it —
// $order->status was read as a plain string. The property is resolved
// both by Larastan and by Eloquent at runtime, so it is the single
// source of truth here.

#[Fillable([
    'reference',
    'customer_id',
    'customer_name',
    'customer_phone',
    'customer_email',
    'delivery_address',
    'fulfilment',
    'shipping_zone_id',
    'shipping_zone_name',
    'coupon_id',
    'coupon_code',
    'status',
    'subtotal',
    'discount_amount',
    'delivery_fee',
    'total',
    'admin_notes',
    'locale',
    'consent_accepted_at',
    'stock_restored_at',
    'pos_deducted_at',
    'customer_archived_at',
    'carrier_name',
    'tracking_number',
    'shipped_at',
    'delivered_at',
    'review_requested_at',
])]
class Order extends Model
{
    protected static function booted(): void
    {
        static::saving(static function (self $order): void {
            if ($order->status === OrderStatus::Delivered) {
                if ($order->pos_deducted_at === null) {
                    $order->forceFill(['pos_deducted_at' => now()]);
                }
                if ($order->delivered_at === null) {
                    $order->forceFill(['delivered_at' => now()]);
                }
            }
        });
    }

    /** @var array<string, string> */
    protected $casts = [
        'customer_id' => 'integer',
        'shipping_zone_id' => 'integer',
        'coupon_id' => 'integer',
        'fulfilment' => FulfilmentMethod::class,
        'status' => OrderStatus::class,
        'subtotal' => 'integer',
        'discount_amount' => 'integer',
        'delivery_fee' => 'integer',
        'total' => 'integer',
        'consent_accepted_at' => 'datetime',
        'stock_restored_at' => 'datetime',
        'pos_deducted_at' => 'datetime',
        'customer_archived_at' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
        'review_requested_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<ShippingZone, $this>
     */
    public function shippingZone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class);
    }

    /**
     * @return BelongsTo<Coupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<OrderReturn, $this>
     */
    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class)->latest('id');
    }

    public function isConfirmed(): bool
    {
        return $this->status === OrderStatus::Confirmed;
    }

    public function isCancelled(): bool
    {
        return $this->status === OrderStatus::Cancelled;
    }

    /** True once cancel() has returned this order's stock to the shelf. */
    public function stockWasRestored(): bool
    {
        return $this->stock_restored_at !== null;
    }

    /** Customers may self-cancel only while the order is still New (before shop confirmation). */
    public function canBeCancelledByCustomer(): bool
    {
        return $this->status === OrderStatus::New;
    }

    /** Customers may archive/hide completed or cancelled orders from their own list (accounting row stays intact). */
    public function canBeArchivedByCustomer(): bool
    {
        return in_array($this->status, [OrderStatus::Delivered, OrderStatus::Cancelled], true);
    }
}
