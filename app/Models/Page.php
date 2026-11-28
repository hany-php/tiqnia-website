<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\SiteShellData;
use App\Support\TiqniaConfig;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'slug',
    'title',
    'sections',
    'seo_title',
    'seo_description',
    'is_system',
    'is_homepage',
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
            if ($page->is_system || $page->is_homepage) {
                return false;
            }

            return null;
        });

        static::saving(static function (self $page): void {
            if ($page->is_homepage) {
                $page->is_published = true;

                if ($page->published_at === null) {
                    $page->forceFill(['published_at' => now()]);
                }
            }
        });

        static::saved(static function (self $page): void {
            if ($page->is_homepage) {
                static::query()
                    ->whereKeyNot($page->getKey())
                    ->where('is_homepage', true)
                    ->update(['is_homepage' => false]);
            }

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
            'is_homepage' => 'boolean',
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

    public static function resolveHomepage(): ?self
    {
        return static::query()
            ->where('is_homepage', true)
            ->first()
            ?? static::query()->where('slug', 'home')->first();
    }

    public function setAsHomepage(): void
    {
        DB::transaction(function (): void {
            static::query()
                ->whereKeyNot($this->getKey())
                ->where('is_homepage', true)
                ->update(['is_homepage' => false]);

            $this->forceFill([
                'is_homepage' => true,
                'is_published' => true,
                'published_at' => $this->published_at ?? now(),
            ])->save();
        });
    }

    public function publicUrl(string $locale = 'ar'): string
    {
        $prefix = $locale === TiqniaConfig::defaultLocale() ? '' : '/'.$locale;

        if ($this->is_homepage) {
            return $prefix === '' ? '/' : $prefix;
        }

        return $prefix.'/'.ltrim($this->slug, '/');
    }
}
