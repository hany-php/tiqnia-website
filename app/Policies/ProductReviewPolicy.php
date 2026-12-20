<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\AuthorizesAdminCrud;

class ProductReviewPolicy
{
    use AuthorizesAdminCrud;

    protected function permissionPrefix(): string
    {
        return 'product_reviews';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
