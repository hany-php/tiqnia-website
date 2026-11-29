<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\MaterialSymbolCatalog;
use App\Services\SiteShellData;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'slug',
    'placeholder_icon',
    'name',
    'sort_order',
    'is_active',
])]
class ProjectCategory extends Model implements HasMedia
{
    use HasTranslations;
    use InteractsWithMedia;

    /** @var list<string> */
    public array $translatable = ['name'];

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
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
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

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->nonQueued()
            ->fit(Fit::Crop, 400, 300)
            ->format('webp')
            ->quality(78);

        $this->addMediaConversion('card')
            ->nonQueued()
            ->fit(Fit::Crop, 640, 420)
            ->format('webp')
            ->quality(78);

        $this->addMediaConversion('hero')
            ->nonQueued()
            ->fit(Fit::Contain, 1200, 800)
            ->format('webp')
            ->quality(80);
    }

    public function coverUrl(string $conversion = 'card'): ?string
    {
        $media = $this->getFirstMedia('cover');

        if ($media === null) {
            return null;
        }

        $url = $media->hasGeneratedConversion($conversion)
            ? $media->getUrl($conversion)
            : $media->getUrl();

        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : $url;
    }

    public function resolvedIcon(): string
    {
        $manual = MaterialSymbolCatalog::sanitize($this->placeholder_icon);
        if ($manual !== null) {
            return $manual;
        }

        return self::inferIconFromText(
            $this->slug.' '.(string) $this->getTranslation('name', 'ar', false).' '.(string) $this->getTranslation('name', 'en', false),
        );
    }

    public static function inferIconFromText(string $text): string
    {
        $haystack = mb_strtolower($text);

        $rules = [
            'videocam' => ['camera', 'cctv', 'surveillance', 'security', 'مراقب', 'كاميرا', 'أمن'],
            'local_fire_department' => ['fire', 'alarm', 'safety', 'حريق', 'إنذار', 'سلام'],
            'code' => ['software', 'web', 'app', 'ecommerce', 'erp', 'برمج', 'موقع', 'تطبيق', 'متجر'],
            'campaign' => ['marketing', 'social', 'campaign', 'seo', 'ads', 'تسويق', 'حمل', 'إعلان'],
            'point_of_sale' => ['pos', 'cashier', 'accounting', 'كاشير', 'محاسب', 'نقاط بيع'],
            'router' => ['network', 'wifi', 'fiber', 'شبك', 'واي فاي', 'راوتر'],
            'computer' => ['hardware', 'computer', 'laptop', 'pc', 'maintenance', 'device', 'أجهز', 'كمبيوتر', 'لابتوب', 'صيان'],
            'sensors' => ['smart', 'sensor', 'access', 'ذكي', 'حساس', 'بواب'],
        ];

        foreach ($rules as $icon => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($haystack, $keyword)) {
                    return $icon;
                }
            }
        }

        return 'work';
    }
}
