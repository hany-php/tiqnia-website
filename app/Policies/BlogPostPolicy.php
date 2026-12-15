<?php

declare(strict_types=1);

namespace App\Policies;

use App\Policies\Concerns\AuthorizesAdminCrud;

class BlogPostPolicy
{
    use AuthorizesAdminCrud;

    protected function permissionPrefix(): string
    {
        return 'blog_posts';
    }
}
