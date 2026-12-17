<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id',
    'customer_id',
    'email',
    'locale',
    'unsubscribe_token',
    'consent_accepted_at',
    'notified_at',
])]
class StockAlert extends Model
{
    /** @var array<string, string> */
    protected $casts = [
        'product_id' => 'integer',
        'customer_id' => 'integer',
        'consent_accepted_at' => 'datetime',
        'notified_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(static function (self $alert): void {
            $alert->email = mb_strtolower(trim($alert->email));
        });
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('notified_at');
    }
}
