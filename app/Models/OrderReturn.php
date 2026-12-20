<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderReturnStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property OrderReturnStatus $status
 * @property Carbon|null $stock_restored_at
 * @property Carbon|null $resolved_at
 */
#[Fillable([
    'reference',
    'order_id',
    'customer_id',
    'status',
    'reason',
    'notes',
    'admin_notes',
    'refund_amount',
    'stock_restored_at',
    'resolved_at',
])]
class OrderReturn extends Model
{
    /** @var array<string, string> */
    protected $casts = [
        'order_id' => 'integer',
        'customer_id' => 'integer',
        'status' => OrderReturnStatus::class,
        'refund_amount' => 'integer',
        'stock_restored_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return HasMany<OrderReturnItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderReturnItem::class)->orderBy('id');
    }

    public function stockWasRestored(): bool
    {
        return $this->stock_restored_at !== null;
    }
}
