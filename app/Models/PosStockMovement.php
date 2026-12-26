<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'external_movement_id',
    'product_id',
    'barcode',
    'delta',
    'before_qty',
    'after_qty',
    'occurred_at',
    'created_at',
])]
class PosStockMovement extends Model
{
    public $timestamps = false;

    /** @var array<string, string> */
    protected $casts = [
        'product_id' => 'integer',
        'delta' => 'integer',
        'before_qty' => 'integer',
        'after_qty' => 'integer',
        'occurred_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
