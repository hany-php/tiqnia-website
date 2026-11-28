<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\SiteShellData;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'key',
    'name',
    'layout',
    'eyebrow',
    'heading',
    'subheading',
    'body',
    'cta_label',
    'cta_url',
    'secondary_cta_label',
    'secondary_cta_url',
    'items',
    'image',
    'default_background',
    'is_active',
    'sort_order',
])]
class ContentBlock extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = [
        'name',
        'eyebrow',
        'heading',
        'subheading',
        'body',
        'cta_label',
        'secondary_cta_label',
        'items',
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
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @return array<string, string>
     */
    public static function layoutOptions(): array
    {
        return [
            'text_only' => __('ui.admin_custom_block_layout_text_only'),
            'split_start' => __('ui.admin_custom_block_layout_split_start'),
            'split_end' => __('ui.admin_custom_block_layout_split_end'),
            'centered_banner' => __('ui.admin_custom_block_layout_centered_banner'),
            'cards_grid' => __('ui.admin_custom_block_layout_cards_grid'),
        ];
    }
}
