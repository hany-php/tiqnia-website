<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $last_categories_acked_at
 * @property Carbon|null $last_products_acked_at
 * @property Carbon|null $last_seen_at
 */
#[Fillable([
    'client_id',
    'last_categories_cursor',
    'last_products_cursor',
    'last_categories_acked_at',
    'last_products_acked_at',
    'last_acked_category_events_count',
    'last_acked_product_events_count',
    'last_seen_at',
])]
class PosSyncClient extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_categories_acked_at' => 'datetime',
            'last_products_acked_at' => 'datetime',
            'last_acked_category_events_count' => 'integer',
            'last_acked_product_events_count' => 'integer',
            'last_seen_at' => 'datetime',
        ];
    }
}
