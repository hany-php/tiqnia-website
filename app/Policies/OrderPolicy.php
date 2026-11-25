<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\Order;
use App\Models\User;
use App\Policies\Concerns\AuthorizesAdminCrud;

class OrderPolicy
{
    use AuthorizesAdminCrud;

    protected function permissionPrefix(): string
    {
        return 'orders';
    }

    public function confirm(User $user, Order $order): bool
    {
        return $user->hasPermission(AdminPermission::OrdersConfirm);
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->hasPermission(AdminPermission::OrdersCancel);
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
