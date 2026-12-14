<?php

declare(strict_types=1);

namespace App\Policies;

use App\Policies\Concerns\AuthorizesAdminCrud;

class YoutubePlaylistPolicy
{
    use AuthorizesAdminCrud;

    protected function permissionPrefix(): string
    {
        return 'video_playlists';
    }
}
