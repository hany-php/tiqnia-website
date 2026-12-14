<?php

declare(strict_types=1);

namespace App\Enums;

enum YoutubeDiscoveryStatus: string
{
    case Pending = 'pending';
    case Imported = 'imported';
    case Dismissed = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('ui.admin_video_discovery_status_pending'),
            self::Imported => __('ui.admin_video_discovery_status_imported'),
            self::Dismissed => __('ui.admin_video_discovery_status_dismissed'),
        };
    }
}
