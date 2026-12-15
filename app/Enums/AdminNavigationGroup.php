<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AdminNavigationGroup: string implements HasLabel
{
    case Content = 'content';
    case Catalog = 'catalog';
    case Videos = 'videos';
    case Blog = 'blog';
    case Engagement = 'engagement';
    case Reports = 'reports';
    case Settings = 'settings';

    public function getLabel(): string
    {
        return match ($this) {
            self::Content => __('ui.admin_nav_group_content'),
            self::Catalog => __('ui.admin_nav_group_catalog'),
            self::Videos => __('ui.admin_nav_group_videos'),
            self::Blog => __('ui.admin_nav_group_blog'),
            self::Engagement => __('ui.admin_nav_group_engagement'),
            self::Reports => __('ui.admin_nav_group_reports'),
            self::Settings => __('ui.admin_nav_group_settings'),
        };
    }
}
