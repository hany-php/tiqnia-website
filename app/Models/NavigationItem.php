<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NavigationLocation;
use App\Services\SiteShellData;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'location',
    'label',
    'url',
    'open_in_new_tab',
    'is_cta',
    'is_visible',
    'sort_order',
])]
class NavigationItem extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['label'];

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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'location' => NavigationLocation::class,
            'open_in_new_tab' => 'boolean',
            'is_cta' => 'boolean',
            'is_visible' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForLocation(Builder $query, NavigationLocation $location): Builder
    {
        return $query
            ->where('location', $location->value)
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
