<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CouponDiscountType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'code',
    'name',
    'discount_type',
    'discount_value',
    'max_discount',
    'min_order_subtotal',
    'max_uses',
    'max_uses_per_customer',
    'used_count',
    'starts_at',
    'expires_at',
    'is_active',
    'applies_to_all_products',
])]
class Coupon extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = [
        'name',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'discount_type' => CouponDiscountType::class,
        'discount_value' => 'integer',
        'max_discount' => 'integer',
        'min_order_subtotal' => 'integer',
        'max_uses' => 'integer',
        'max_uses_per_customer' => 'integer',
        'used_count' => 'integer',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
        'applies_to_all_products' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(static function (self $coupon): void {
            $coupon->code = mb_strtoupper(trim($coupon->code));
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
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'coupon_product');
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
     * Computes discount in piasters, clamped to [0, $subtotalPiasters].
     */
    public function calculateDiscount(int $subtotalPiasters): int
    {
        if ($subtotalPiasters <= 0) {
            return 0;
        }

        if ($this->discount_type === CouponDiscountType::Percent) {
            $percent = min(100, max(0, $this->discount_value));
            $discount = (int) round($subtotalPiasters * ($percent / 100));

            if ($this->max_discount !== null && $this->max_discount > 0) {
                $discount = min($discount, $this->max_discount);
            }

            return min($subtotalPiasters, max(0, $discount));
        }

        return min($subtotalPiasters, max(0, $this->discount_value));
    }
}
