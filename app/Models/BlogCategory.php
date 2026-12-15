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
    'description',
    'seo_title',
    'seo_description',
    'icon',
    'is_active',
    'sort_order',
])]
class BlogCategory extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = [
        'name',
        'description',
        'seo_title',
        'seo_description',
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<BlogPost, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(BlogPost::class, 'blog_category_id');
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

    public function localizedName(string $locale = 'ar'): string
    {
        $value = trim((string) $this->getTranslation('name', $locale, true));

        return $value !== '' ? $value : $this->slug;
    }

    public function publicUrl(string $locale = 'ar'): string
    {
        $prefix = $locale === 'en' ? '/en' : '';

        return $prefix.'/blog?category='.$this->slug;
    }
}
