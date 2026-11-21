<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Page;
use App\Models\User;
use Filament\Facades\Filament;

class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    public function view(User $user, Page $page): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    public function update(User $user, Page $page): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    public function delete(User $user, Page $page): bool
    {
        if ($page->is_system) {
            return false;
        }

        return $this->isAuthorizedAdmin($user);
    }

    public function deleteAny(User $user): bool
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
