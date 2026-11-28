<?php

declare(strict_types=1);

namespace App\Policies;

use App\Policies\Concerns\AuthorizesAdminCrud;

class ContentBlockPolicy
{
    use AuthorizesAdminCrud;

    protected function permissionPrefix(): string
    {
        return 'content_blocks';
    }
}
