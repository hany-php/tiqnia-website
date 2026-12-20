<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\FlushesContentCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property Carbon|null $replied_at
 */
#[Fillable([
    'product_id',
    'customer_id',
    'author_name',
    'rating',
    'title',
    'body',
    'is_verified_buyer',
    'is_approved',
    'admin_reply',
    'replied_at',
    'ip_hash',
])]
class ProductReview extends Model
{
    use FlushesContentCache;

    protected static function booted(): void
    {
        static::saving(static function (self $review): void {
            $review->rating = max(1, min(5, (int) $review->rating));

            $reply = is_string($review->admin_reply) ? trim($review->admin_reply) : '';
            if ($reply !== '') {
                $review->admin_reply = $reply;
                if ($review->replied_at === null || $review->isDirty('admin_reply')) {
                    $review->replied_at = now();
                }
            } else {
                $review->admin_reply = null;
                $review->replied_at = null;
            }
        });

        static::saved(static function (self $review): void {
            self::recalculateProductRating((int) $review->product_id);

            if ($review->wasChanged('product_id')) {
                $originalId = $review->getOriginal('product_id');
                if (is_numeric($originalId)) {
                    self::recalculateProductRating((int) $originalId);
                }
            }
        });

        static::deleted(static function (self $review): void {
            self::recalculateProductRating((int) $review->product_id);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_verified_buyer' => 'boolean',
            'is_approved' => 'boolean',
            'replied_at' => 'datetime',
        ];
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
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('is_approved', true);
    }

    public static function recalculateProductRating(int $productId): void
    {
        if ($productId <= 0) {
            return;
        }

        $stats = DB::table('product_reviews')
            ->where('product_id', $productId)
            ->where('is_approved', true)
            ->selectRaw('COUNT(*) as review_count, AVG(rating) as avg_rating')
            ->first();

        $count = $stats !== null ? max(0, (int) $stats->review_count) : 0;
        $avg = $count > 0 && $stats->avg_rating !== null
            ? round(max(1.0, min(5.0, (float) $stats->avg_rating)), 2)
            : 0.0;

        Product::query()
            ->whereKey($productId)
            ->update([
                'approved_reviews_count' => $count,
                'approved_reviews_avg' => $avg,
            ]);
    }
}
