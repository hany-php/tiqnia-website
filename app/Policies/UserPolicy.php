<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AdminPermission;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(AdminPermission::UsersView);
    }

    public function view(User $user, User $model): bool
    {
        return $user->hasPermission(AdminPermission::UsersView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(AdminPermission::UsersCreate);
    }

    public function update(User $user, User $model): bool
    {
        if (! $user->hasPermission(AdminPermission::UsersUpdate)) {
            return false;
        }

        // Non-super-admins cannot modify super-admin accounts.
        if ($model->is_super_admin && ! $user->is_super_admin) {
            return false;
        }

        return true;
    }

    public function delete(User $user, User $model): bool
    {
        if (! $user->hasPermission(AdminPermission::UsersDelete)) {
            return false;
        }

        // Users can never delete themselves.
        if ($model->getKey() === $user->getKey()) {
            return false;
        }

        // Non-super-admins cannot delete super-admin accounts.
        if ($model->is_super_admin && ! $user->is_super_admin) {
            return false;
        }

        // Prevent deleting the last active super-admin account.
        if ($model->isLastActiveSuperAdmin()) {
            return false;
        }

        return true;
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasPermission(AdminPermission::UsersDelete);
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
