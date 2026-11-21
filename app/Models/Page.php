<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\SiteShellData;
use App\Support\TiqniaConfig;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'slug',
    'title',
    'sections',
    'seo_title',
    'seo_description',
    'is_system',
    'is_published',
    'published_at',
    'sort_order',
])]
class Page extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = [
        'title',
        'seo_title',
        'seo_description',
        'sections',
    ];

    protected static function booted(): void
    {
        static::deleting(static function (self $page): ?bool {
            if ($page->is_system) {
                return false;
            }

            return null;
        });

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
            'is_system' => 'boolean',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'sort_order' => 'integer',
        ];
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
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function publicUrl(string $locale = 'ar'): string
    {
        $prefix = $locale === TiqniaConfig::defaultLocale() ? '' : '/'.$locale;

        if ($this->slug === 'home') {
            return $prefix === '' ? '/' : $prefix;
        }

        return $prefix.'/'.ltrim($this->slug, '/');
    }
}
