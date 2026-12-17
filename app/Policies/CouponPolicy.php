<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\AuthorizesAdminCrud;

class CouponPolicy
{
    use AuthorizesAdminCrud;

    protected function permissionPrefix(): string
    {
        return 'coupons';
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
