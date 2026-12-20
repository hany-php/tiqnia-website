<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_return_id',
    'order_item_id',
    'product_id',
    'product_name',
    'quantity',
    'unit_price_snapshot',
    'unit_cost_snapshot',
    'line_refund',
])]
class OrderReturnItem extends Model
{
    /** @var array<string, string> */
    protected $casts = [
        'quantity' => 'integer',
        'unit_price_snapshot' => 'integer',
        'unit_cost_snapshot' => 'integer',
        'line_refund' => 'integer',
    ];

    /**
     * @return BelongsTo<OrderReturn, $this>
     */
    public function orderReturn(): BelongsTo
    {
        return $this->belongsTo(OrderReturn::class, 'order_return_id');
    }

    /**
     * @return BelongsTo<OrderItem, $this>
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
