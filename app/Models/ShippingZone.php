<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\SiteShellData;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'slug',
    'name',
    'estimated_delivery',
    'fee',
    'free_shipping_threshold',
    'is_active',
    'sort_order',
])]
class ShippingZone extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = [
        'name',
        'estimated_delivery',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'fee' => 'integer',
        'free_shipping_threshold' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(static function (): void {
            SiteShellData::flushCache();
        });

        static::deleted(static function (): void {
            SiteShellData::flushCache();
        });
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Computes effective shipping fee in piasters for a given merchandise subtotal.
     */
    public function calculateFee(int $subtotalPiasters): int
    {
        $baseFee = max(0, $this->fee);

        if ($baseFee === 0) {
            return 0;
        }

        if ($this->free_shipping_threshold !== null && $this->free_shipping_threshold > 0 && $subtotalPiasters >= $this->free_shipping_threshold) {
            return 0;
        }

        return $baseFee;
    }
}
