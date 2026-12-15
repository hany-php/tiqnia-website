<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\Customer;
use App\Models\User;

final class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(AdminPermission::CustomersView);
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->hasPermission(AdminPermission::CustomersView);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->hasPermission(AdminPermission::CustomersUpdate);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->hasPermission(AdminPermission::CustomersDelete);
    }
}
