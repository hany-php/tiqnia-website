<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Target path in repo: app/Models/OrderItem.php
// A snapshot row: product_name / product_slug / unit_price are frozen at
// order time and never change when the product is edited later.

#[Fillable([
    'order_id',
    'product_id',
    'product_name',
    'product_slug',
    'quantity',
    'unit_price',
    'unit_cost_snapshot',
    'line_total',
])]
class OrderItem extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'integer', // Piasters, snapshot.
            'unit_cost_snapshot' => 'integer', // Piasters, admin-only snapshot.
            'line_total' => 'integer', // Piasters, snapshot.
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
