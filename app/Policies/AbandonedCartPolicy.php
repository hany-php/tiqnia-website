<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\AuthorizesAdminCrud;

class AbandonedCartPolicy
{
    use AuthorizesAdminCrud;

    protected function permissionPrefix(): string
    {
        return 'abandoned_carts';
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
