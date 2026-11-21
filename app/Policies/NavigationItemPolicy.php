<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\NavigationItem;
use App\Models\User;
use Filament\Facades\Filament;

class NavigationItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    public function view(User $user, NavigationItem $navigationItem): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    public function update(User $user, NavigationItem $navigationItem): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    public function delete(User $user, NavigationItem $navigationItem): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    public function reorder(User $user): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    private function isAuthorizedAdmin(User $user): bool
    {
        if (! $user->exists) {
            return false;
        }

        return $user->canAccessPanel(Filament::getPanel('admin'));
    }
}
