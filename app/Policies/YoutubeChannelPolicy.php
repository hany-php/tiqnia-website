<?php

declare(strict_types=1);

namespace App\Policies;

use App\Policies\Concerns\AuthorizesAdminCrud;

class YoutubeChannelPolicy
{
    use AuthorizesAdminCrud;

    protected function permissionPrefix(): string
    {
        return 'videos';
    }
}
