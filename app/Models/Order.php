<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Target path in repo: app/Models/Order.php
// Pattern copied from App\Models\Inquiry (Fillable attribute + casts()).
// Money: integer piasters. No card data is ever stored on this model.

#[Fillable([
    'reference',
    'customer_name',
    'customer_phone',
    'delivery_address',
    'fulfilment',
    'status',
    'subtotal',
    'delivery_fee',
    'total',
    'admin_notes',
    'locale',
    'consent_accepted_at',
    'stock_restored_at',
])]
/**
 * @property FulfilmentMethod $fulfilment
 * @property OrderStatus $status
 */
class Order extends Model
{
    /**
     * @return array{fulfilment: class-string<\App\Enums\FulfilmentMethod>, status: class-string<\App\Enums\OrderStatus>, subtotal: 'integer', delivery_fee: 'integer', total: 'integer', consent_accepted_at: 'datetime', stock_restored_at: 'datetime'}
     */
    protected function casts(): array
    {
        return [
            'fulfilment' => FulfilmentMethod::class,
            'status' => OrderStatus::class,
            'subtotal' => 'integer',
            'delivery_fee' => 'integer',
            'total' => 'integer',
            'consent_accepted_at' => 'datetime',
            'stock_restored_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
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
}
