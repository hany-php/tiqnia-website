<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $warranty_starts_at
 * @property Carbon|null $warranty_ends_at
 */
#[Fillable([
    'order_item_id',
    'product_id',
    'serial_number',
    'warranty_months',
    'warranty_starts_at',
    'warranty_ends_at',
    'notes',
])]
class OrderItemSerial extends Model
{
    protected static function booted(): void
    {
        static::saving(static function (self $serial): void {
            $serial->serial_number = strtoupper(trim($serial->serial_number));
            $serial->warranty_months = max(0, min(120, (int) $serial->warranty_months));

            if ($serial->warranty_starts_at === null) {
                $serial->warranty_starts_at = Carbon::today();
            }

            if ($serial->warranty_ends_at === null || $serial->isDirty(['warranty_starts_at', 'warranty_months'])) {
                $start = $serial->warranty_starts_at->copy();
                $serial->warranty_ends_at = $start->addMonths($serial->warranty_months);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'warranty_months' => 'integer',
            'warranty_starts_at' => 'date',
            'warranty_ends_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<OrderItem, $this>
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function isActive(): bool
    {
        return $this->warranty_ends_at !== null
            && ($this->warranty_ends_at->isToday() || $this->warranty_ends_at->isFuture());
    }

    public function daysRemaining(): int
    {
        if (! $this->isActive() || $this->warranty_ends_at === null) {
            return 0;
        }

        return max(0, (int) Carbon::today()->diffInDays($this->warranty_ends_at->copy()->startOfDay(), false));
    }
}
